<?php

namespace App\Http\Controllers;

use App\Services\SiteGenerator;
use Illuminate\Support\Facades\Log;
use Throwable;
use App\Models\Question;
use App\Services\QuestionBuilder;
use App\Services\FactExtractor;
use App\Services\SourceReader;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SiteController extends Controller
{
    // show the empty form
    public function create()
    {
        return view('sites.create');
    }

    // receive the submitted form
    public function store(Request $request)
    {
        // validate
        $data = $request->validate([
            'business_name'       => ['required', 'string', 'max:255'],
            'city'                => ['required', 'string', 'max:255'],
            'google_business_url' => ['nullable', 'url:http,https', 'max:2000'],
            'social_links'        => ['nullable', 'string', 'max:3000'],
            'notes'               => ['nullable', 'string', 'max:10000'],
            'files'               => ['nullable', 'array', 'max:10'],
            'files.*'             => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $links = collect(preg_split('/\r\n|\r|\n/', $data['social_links'] ?? ''))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();

        foreach ($links as $link) {
            $valid = filter_var($link, FILTER_VALIDATE_URL)
                && Str::startsWith($link, ['http://', 'https://']);

            if (! $valid) {
                return back()->withInput()->withErrors([
                    'social_links' => "\"$link\" is not a valid link. Each link must start with https://",
                ]);
            }
        }

        // save 
        $site = DB::transaction(function () use ($data, $links, $request) {

            $site = Site::create([
                'token'               => Str::random(40),
                'business_name'       => $data['business_name'],
                'city'                => $data['city'],
                'google_business_url' => $data['google_business_url'] ?? null,
                'social_links'        => $links->all(),
            ]);

            // google business link 
            if (! empty($data['google_business_url'])) {
                $site->sources()->create([
                    'type'   => 'link',
                    'url'    => $data['google_business_url'],
                    'status' => 'pending',
                ]);
            }

            //  website link 
            foreach ($links as $link) {
                $site->sources()->create([
                    'type'   => 'link',
                    'url'    => $link,
                    'status' => 'pending',
                ]);
            }

            if (! empty($data['notes'])) {
                $site->sources()->create([
                    'type'     => 'manual',
                    'raw_text' => $data['notes'],
                    'status'   => 'ok',
                ]);
            }

            // uploaded files 
            foreach ($request->file('files', []) as $file) {
                $safeName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
                    . '.' . $file->extension();

                $path = $file->storeAs("sites/{$site->id}", Str::random(6) . '-' . $safeName);

                $site->sources()->create([
                    'type'   => $file->getMimeType() === 'application/pdf' ? 'pdf' : 'image',
                    'path'   => $path,
                    'status' => 'pending',
                ]);
            }

            return $site;
        });

        return redirect()->route('sites.show', $site);
    }

    // confirmation page 
    public function show(Site $site)
    {
        $site->load(['sources', 'facts.source']);

        return view('sites.show', ['site' => $site]);
    }

    public function process(Site $site, SourceReader $reader)
    {
        set_time_limit(120); // fetching several sites can take a while

        foreach ($site->sources()->where('status', 'pending')->get() as $source) {
            $reader->read($source);
        }

        return redirect()->route('sites.show', $site);
    }


    public function extract(Site $site, FactExtractor $extractor)
    {
        set_time_limit(300);

        $r = $extractor->extractForSite($site);

        $message = "Found {$r['saved']} facts from {$r['sources']} source(s).";
        if ($r['rejected'] > 0) {
            $message .= " {$r['rejected']} unsupported item(s) were discarded because they could not be verified in your sources.";
        }
        if ($r['failed'] > 0) {
            $message .= " {$r['failed']} source(s) failed: {$r['error']}";
        }
        
        return redirect()->route('sites.show', $site)->with('status', $message);
    }

        // Show questions about missing or conflicting details
    public function review(Site $site, QuestionBuilder $builder)
    {
        if ($site->sources()->where('status', 'pending')->exists()) {
            return redirect()->route('sites.show', $site)
            ->with('status', 'Please click "Read my sources" first.');
        }
        // Facts must be extracted first, or everything would look "missing"
        if ($site->sources()->where('status', 'ok')->whereNull('extracted_at')->exists()) {
            return redirect()->route('sites.show', $site)
                ->with('status', 'Please click "Find facts in my sources" first.');
        }

        $builder->build($site);

        return view('sites.review', [
            'site'      => $site,
            'questions' => $site->questions()->whereNull('answer')->orderBy('id')->get(),
            'confirmed' => $site->facts()->where('status', 'confirmed')->count(),
            'hidden'    => $site->questions()->where('answer', Question::NONE)->pluck('fact_key'),
        ]);
    }

    // Save the answers
    public function answer(Request $request, Site $site, QuestionBuilder $builder)
    {
        $answers = (array) $request->input('answers', []);
        $errors  = [];

        foreach ($site->questions()->whereNull('answer')->get() as $question) {
            $choice = $answers[$question->id]['choice'] ?? null;

            if (! $choice) {
                $errors["q{$question->id}"] = 'Please choose an answer.';
                continue;
            }

            $custom = isset($answers[$question->id]['custom']) ? (string) $answers[$question->id]['custom'] : null;

            if ($error = $builder->answer($site, $question, (string) $choice, $custom)) {
                $errors["q{$question->id}"] = $error;
            }
        }

        if ($errors) {
            return back()->withInput()->withErrors($errors);
        }

        return redirect()->route('sites.review', $site);
    }

        // Write the website from confirmed facts
    public function generate(Site $site, QuestionBuilder $builder, SiteGenerator $generator)
    {
        if ($site->sources()->where('status', 'pending')->exists()) {
            return redirect()->route('sites.show', $site)
            ->with('status', 'Please click "Read my sources" first.');
        }
        if ($site->sources()->where('status', 'ok')->whereNull('extracted_at')->exists()) {
            return redirect()->route('sites.show', $site)
                ->with('status', 'Please click "Find facts in my sources" first.');
        }

        $builder->build($site);

        if ($site->questions()->whereNull('answer')->exists()) {
            return redirect()->route('sites.review', $site);
        }

        set_time_limit(180);

        try {
            $warnings = $generator->generate($site);
        } catch (Throwable $e) {
            Log::warning('Site generation failed', ['site' => $site->id, 'error' => $e->getMessage()]);

            return redirect()->route('sites.review', $site)
                ->with('status', 'We could not write your website just now: ' . $e->getMessage());
        }

            return redirect()->route('sites.edit', $site)->with('warnings', $warnings);
    }

    public function preview(Request $request, Site $site)
    {
        $sections = $site->sections()->get()->keyBy('type');

        if ($sections->isEmpty()) {
            return redirect()->route('sites.review', $site);
        }

        return view('site.page', [
            'site'     => $site,
            'sections' => $sections,
            'preview'  => ! $request->boolean('embed'),
        ]);
    }

        // Let the owner paste details later, for example after a link was blocked
    public function addNotes(Request $request, Site $site)
    {
        $data = $request->validate([
            'notes' => ['required', 'string', 'min:10', 'max:10000'],
        ]);

        $site->sources()->create([
            'type'     => 'manual',
            'raw_text' => trim($data['notes']),
            'status'   => 'ok',
        ]);

        return redirect()->route('sites.show', $site)
            ->with('status', 'Added. Click "Find facts in my sources" to use it.');
    }

}