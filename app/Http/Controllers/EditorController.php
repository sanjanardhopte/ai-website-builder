<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\Site;
use App\Services\SiteGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class EditorController extends Controller
{
    public const LABELS = [
        'hero'     => 'Top banner',
        'about'    => 'About us',
        'menu'     => 'Menu',
        'services' => 'Services and specialties',
        'hours'    => 'Opening hours',
        'contact'  => 'Contact details',
    ];

    public function edit(Site $site)
    {
        $sections = $site->sections()->get();

        if ($sections->isEmpty()) {
            return redirect()->route('sites.review', $site);
        }

        return view('sites.edit', ['site' => $site, 'sections' => $sections]);
    }

    // Save the owner's changes to one section
    public function update(Request $request, Site $site, Section $section): RedirectResponse
    {
        abort_unless($section->site_id === $site->id, 404);

        $content = match ($section->type) {
            'hero'     => $this->hero($request),
            'about'    => $this->about($request),
            'menu'     => $this->menu($request),
            'services' => $this->services($request),
            'hours'    => $this->hours($request),
            'contact'  => $this->contact($request),
            default    => abort(404),
        };

        $section->update(['content' => $content]);

        if ($section->type === 'contact') {
            $this->syncContactFacts($site, $content);
        }

        return $this->backTo($site, $section, 'ok', 'Saved. The preview is updated.');
    }

        // Rewrite one section from the confirmed facts
    public function regenerate(Request $request, Site $site, Section $section, SiteGenerator $generator): RedirectResponse
    {
        abort_unless($section->site_id === $site->id, 404);

        $data = $request->validate(['instruction' => ['nullable', 'string', 'max:200']]);
        $instruction = trim((string) ($data['instruction'] ?? ''));
        $usesAi = in_array($section->type, ['hero', 'about'], true);

        set_time_limit(120);

        try {
            $warnings = $generator->regenerateSection($site, $section->type, $instruction !== '' ? $instruction : null);
        } catch (RuntimeException $e) {
            return $this->backTo($site, $section, 'bad', $e->getMessage());
        } catch (Throwable $e) {
            Log::warning('Section regenerate failed', ['section' => $section->id, 'error' => $e->getMessage()]);

            return $this->backTo($site, $section, 'bad', 'We could not rewrite this just now: ' . $e->getMessage());
        }

        $text = $usesAi
            ? ($instruction !== '' ? "Rewritten with your style request: \"{$instruction}\"." : 'Rewritten using the same facts.')
            : 'Reset from your confirmed facts.';

        return $this->backTo($site, $section, 'ok', $text, $warnings);
    }

    public function publish(Site $site): RedirectResponse
    {
        if (! $site->sections()->exists()) {
            return redirect()->route('sites.review', $site);
        }

        $site->update([
            'slug'         => $site->slug ?: $this->uniqueSlug($site),
            'status'       => 'published',
            'published_at' => now(),
        ]);

        return redirect()->route('sites.edit', $site)->with('status', 'Your website is published.');
    }

    public function unpublish(Site $site): RedirectResponse
    {
        $site->update(['status' => 'draft']);

        return redirect()->route('sites.edit', $site)->with('status', 'Your website is no longer public.');
    }


    private function hero(Request $request): array
    {
        $data = $request->validate([
            'headline'    => ['required', 'string', 'max:120'],
            'subheadline' => ['nullable', 'string', 'max:300'],
        ]);

        return [
            'headline'    => trim($data['headline']),
            'subheadline' => trim($data['subheadline'] ?? ''),
        ];
    }

    private function about(Request $request): array
    {
        $data = $request->validate([
            'paragraphs' => ['nullable', 'string', 'max:4000'],
            'highlights' => ['nullable', 'string', 'max:2000'],
        ]);

        $paragraphs = collect(preg_split('/\R\s*\R/u', trim($data['paragraphs'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($paragraph) => trim($paragraph))
            ->filter()
            ->values()
            ->all();

        return ['paragraphs' => $paragraphs, 'highlights' => $this->lines($data['highlights'] ?? '')];
    }

    private function menu(Request $request): array
    {
        $data = $request->validate([
            'items'               => ['nullable', 'array', 'max:150'],
            'items.*.name'        => ['nullable', 'string', 'max:80'],
            'items.*.description' => ['nullable', 'string', 'max:200'],
            'items.*.price'       => ['nullable', 'string', 'max:20'],
        ]);

        $items = collect($data['items'] ?? [])
            ->map(fn ($item) => [
                'name'        => trim($item['name'] ?? ''),
                'description' => trim($item['description'] ?? ''),
                'price'       => trim($item['price'] ?? '') ?: null,
            ])
            ->filter(fn ($item) => $item['name'] !== '')   // an empty name removes the item
            ->values()
            ->all();

        return ['items' => $items];
    }

    private function services(Request $request): array
    {
        $data = $request->validate([
            'services'    => ['nullable', 'string', 'max:2000'],
            'specialties' => ['nullable', 'string', 'max:2000'],
        ]);

        return [
            'services'    => $this->lines($data['services'] ?? ''),
            'specialties' => $this->lines($data['specialties'] ?? ''),
        ];
    }

    private function hours(Request $request): array
    {
        $data = $request->validate([
            'rows'         => ['nullable', 'array', 'max:20'],
            'rows.*.label' => ['nullable', 'string', 'max:40'],
            'rows.*.value' => ['nullable', 'string', 'max:60'],
        ]);

        $rows = collect($data['rows'] ?? [])
            ->map(fn ($row) => ['label' => trim($row['label'] ?? ''), 'value' => trim($row['value'] ?? '')])
            ->filter(fn ($row) => $row['value'] !== '')
            ->values()
            ->all();

        return ['rows' => $rows];
    }

    private function contact(Request $request): array
    {
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[\d\s+\-().]+$/', function ($attribute, $value, $fail) {
                $digits = strlen(preg_replace('/\D/', '', (string) $value));
                if ($digits < 7 || $digits > 15) {
                    $fail('Please enter a valid phone number.');
                }
            }],
            'email'    => ['nullable', 'email', 'max:120'],
            'address'  => ['nullable', 'string', 'max:250'],
            'location' => ['nullable', 'string', 'max:120'],
        ]);

        return array_filter(array_map(fn ($value) => $value === null ? null : trim($value), $data));
    }

   
    private function syncContactFacts(Site $site, array $content): void
    {
        foreach (['phone', 'email', 'address'] as $key) {
            $new = $content[$key] ?? null;
            $current = $site->facts()->where('key', $key)->where('status', 'confirmed')->first();

            if (($current?->value) === $new) {
                continue;
            }

            $site->facts()->where('key', $key)->whereIn('status', ['confirmed', 'pending'])->update(['status' => 'rejected']);

            if ($new) {
                $site->facts()->create([
                    'key'      => $key,
                    'value'    => $new,
                    'evidence' => 'Entered by the owner',
                    'status'   => 'confirmed',
                ]);
            }
        }
    }

    private function lines(string $text): array
    {
        return collect(preg_split('/\R/u', $text))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->unique(fn ($line) => mb_strtolower($line))
            ->values()
            ->all();
    }

        // Return to the same section and attach a message for it
    private function backTo(Site $site, Section $section, string $kind, string $text, array $warnings = []): RedirectResponse
    {
        return redirect()->to(route('sites.edit', $site) . '#s' . $section->id)
            ->with('note', [
                'section'  => $section->id,
                'kind'     => $kind,      // ok or bad
                'text'     => $text,
                'warnings' => $warnings,
            ]);
    }

    private function uniqueSlug(Site $site): string
    {
        $base = Str::slug($site->business_name) ?: 'site';
        $slug = $base;
        $number = 2;

        while (Site::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $number++;
        }

        return $slug;
    }
}