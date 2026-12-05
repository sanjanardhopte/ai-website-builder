<?php

namespace App\Services;

use App\Models\Source;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Smalot\PdfParser\Parser;
use Throwable;

class SourceReader
{
    private const BLOCKED_HOSTS = [
        'instagram.com', 'facebook.com', 'fb.com', 'fb.me',
        'twitter.com', 'x.com', 'linkedin.com', 'tiktok.com',
    ];

    private const MAX_CHARS = 50000;       // longest text we store per source
    private const MIN_USEFUL_CHARS = 200;  // below this, the page is "too thin"

    // Read one source and save the result on it.
    public function read(Source $source): void
    {
        try {
            match ($source->type) {
                'link'  => $this->readLink($source),
                'pdf'   => $this->readPdf($source),
                'image' => $this->mark($source, 'skipped', 'Photo saved. Reading photos is not supported yet.'),
                default => null,
            };
        } catch (Throwable $e) {
            Log::warning('Source read failed', ['source' => $source->id, 'error' => $e->getMessage()]);
            $this->mark($source, 'failed', 'We could not read this source. You can paste its details instead.');
        }
    }


    private function readLink(Source $source): void
    {
        $host = parse_url($source->url, PHP_URL_HOST);

        if (! $host) {
            $this->mark($source, 'failed', 'This link does not look valid.');
            return;
        }

        if ($this->hostMatches($host, self::BLOCKED_HOSTS)) {
            $this->mark($source, 'blocked', 'This site does not allow automated reading. Please paste the details you want on your website.');
            return;
        }

        $response = $this->fetch($source->url);

        if (in_array($response->status(), [401, 403, 429], true)) {
            $this->mark($source, 'blocked', 'This site refused automated access (HTTP ' . $response->status() . '). Please paste the details instead.');
            return;
        }

        if (! $response->successful()) {
            $this->mark($source, 'failed', 'The site returned an error (HTTP ' . $response->status() . ').');
            return;
        }

        if (! str_contains(strtolower((string) $response->header('Content-Type')), 'html')) {
            $this->mark($source, 'failed', 'This link is not a normal web page.');
            return;
        }

        $parsed = $this->parseHtml($response->body());
        $text = trim($parsed['structured'] . "\n\n" . $parsed['visible']);

        if (mb_strlen($text) < self::MIN_USEFUL_CHARS) {
            $this->mark($source, 'blocked', 'We found almost no readable text. The page may need a login or be built with JavaScript. Please paste the details instead.');
            return;
        }

        $this->mark($source, 'ok', null, $text);
    }

    private function fetch(string $url): Response
    {
        for ($i = 0; $i < 5; $i++) {
            if (! $this->isPublicUrl($url)) {
                throw new RuntimeException('Not a public web address');
            }

            $response = Http::timeout(8)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; AIWebsiteBuilder/1.0)'])
                ->withOptions(['allow_redirects' => false])
                ->get($url);

            if ($response->redirect()) {
                $location = $response->header('Location');
                if (! $location) {
                    break;
                }
                $url = $this->absoluteUrl($url, $location);
                continue;
            }

            return $response;
        }

        throw new RuntimeException('Too many redirects');
    }


    private function isPublicUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! $parts || empty($parts['host']) || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
            return false;
        }

        $ip = gethostbyname($parts['host']); // gives the name back unchanged if lookup fails

        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    private function absoluteUrl(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $p = parse_url($base);
        $origin = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');

        if (str_starts_with($location, '//')) {
            return $p['scheme'] . ':' . $location;
        }

        return str_starts_with($location, '/') ? $origin . $location : $origin . '/' . $location;
    }

    private function hostMatches(string $host, array $list): bool
    {
        $host = strtolower($host);

        foreach ($list as $domain) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return true;
            }
        }

        return false;
    }

    private function parseHtml(string $html): array
    {
        $html = mb_substr($html, 0, 2000000);

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $lines = [];

        $title = trim($xpath->evaluate('string(//title)'));
        if ($title !== '') {
            $lines[] = 'Page title: ' . $title;
        }

        $description = trim($xpath->evaluate('string(//meta[@name="description"]/@content)'));
        if ($description === '') {
            $description = trim($xpath->evaluate('string(//meta[@property="og:description"]/@content)'));
        }
        if ($description !== '') {
            $lines[] = 'Description: ' . $description;
        }

        $phones = [];
        foreach ($xpath->query('//a[starts-with(@href, "tel:")]/@href') as $node) {
            $phones[] = trim(urldecode(substr($node->nodeValue, 4)));
        }
        if ($phones) {
            $lines[] = 'Phone numbers on page: ' . implode(', ', array_unique($phones));
        }

        $emails = [];
        foreach ($xpath->query('//a[starts-with(@href, "mailto:")]/@href') as $node) {
            $emails[] = trim(explode('?', urldecode(substr($node->nodeValue, 7)))[0]);
        }
        if ($emails) {
            $lines[] = 'Emails on page: ' . implode(', ', array_unique($emails));
        }

    
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $node) {
            $json = trim($node->nodeValue);
            if ($json !== '' && json_decode($json) !== null) {
                $lines[] = 'Structured data: ' . mb_substr($json, 0, 5000);
            }
        }

    
        foreach (['script', 'style', 'noscript', 'svg', 'iframe'] as $tag) {
            foreach (iterator_to_array($dom->getElementsByTagName($tag)) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $body = $dom->getElementsByTagName('body')->item(0);
        $visible = $body ? preg_replace('/\s+/u', ' ', $body->textContent) : '';

        return [
            'structured' => implode("\n", $lines),
            'visible'    => trim($visible),
        ];
    }


    private function readPdf(Source $source): void
    {
        $fullPath = Storage::path($source->path);

        $text = (new Parser())->parseFile($fullPath)->getText();
        $text = trim(preg_replace('/[ \t]+/', ' ', $text));

        if (mb_strlen($text) < 50) {
            $this->mark($source, 'failed', 'We could not find readable text in this PDF. It may be a scanned image.');
            return;
        }

        $this->mark($source, 'ok', null, $text);
    }


    private function mark(Source $source, string $status, ?string $error = null, ?string $text = null): void
    {
        if ($text !== null) {
            // Remove broken characters and keep it a sensible length
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
            $text = mb_substr($text, 0, self::MAX_CHARS);
        }

        $source->update([
            'status'   => $status,
            'error'    => $error,
            'raw_text' => $text ?? $source->raw_text,
        ]);
    }
}