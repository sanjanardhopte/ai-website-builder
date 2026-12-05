<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class GeminiClient
{
    // Ask Gemini for an answer in a fixed JSON shape and return it as a PHP array.
    public function json(string $system, string $user, array $schema, int $maxTokens = 4096): array
    {
        $apiKey = config('services.gemini.key');
        $model  = config('services.gemini.model');

        if (! $apiKey) {
            throw new RuntimeException('GEMINI_API_KEY is missing in your .env file.');
        }

        $started = microtime(true);

        $response = Http::connectTimeout(10)
            ->timeout(60)
            ->withOptions(['force_ip_resolve' => 'v4'])
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->retry(2, 3000, function ($exception) {
                return $exception instanceof RequestException
                    && in_array($exception->response->status(), [429, 500, 503], true);
            }, throw: false)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents'          => [['role' => 'user', 'parts' => [['text' => $user]]]],
                'generationConfig'  => [
                    'temperature'     => 0.4,
                    'maxOutputTokens' => $maxTokens,
                    'responseFormat'  => [
                        'text' => ['mimeType' => 'APPLICATION_JSON', 'schema' => $schema],
                    ],
                ],
            ]);

        Log::info('Gemini call finished', [
            'model'   => $model,
            'status'  => $response->status(),
            'seconds' => round(microtime(true) - $started, 1),
        ]);

        if (! $response->successful()) {
            $message = $response->json('error.message') ?? 'unknown error';
            throw new RuntimeException("Gemini error (HTTP {$response->status()}): {$message}");
        }

        $text = collect($response->json('candidates.0.content.parts', []))->pluck('text')->implode('');
        $data = json_decode($text, true);

        if (! is_array($data)) {
            throw new RuntimeException('Gemini returned an answer we could not read.');
        }

        return $data;
    }
}