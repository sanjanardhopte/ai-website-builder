<?php

namespace App\Services;

use App\Models\Fact;
use App\Models\Question;
use App\Models\Site;
use Illuminate\Support\Facades\DB;

class QuestionBuilder
{
    // Details where a website should show exactly one value
    public const SINGLE = [
        'phone'   => 'phone number',
        'email'   => 'email address',
        'address' => 'street address',
    ];

    // Create questions for anything missing or conflicting, and confirm everything else.
    public function build(Site $site): void
    {
        foreach (self::SINGLE as $key => $label) {
            // Already answered by the owner? Leave it alone.
            if ($site->questions()->where('fact_key', $key)->whereNotNull('answer')->exists()) {
                continue;
            }

            // Rebuild any still-open question from the current facts
            $site->questions()->where('fact_key', $key)->whereNull('answer')->delete();

            $facts = $site->facts()->with('source')
                ->where('key', $key)
                ->where('status', '!=', 'rejected')
                ->get();

            $distinct = $facts->unique(fn (Fact $fact) => $this->normalize($key, $fact->value))->values();

            $article = in_array(strtolower($label[0]), ['a', 'e', 'i', 'o', 'u'], true) ? 'an' : 'a';

            if ($distinct->isEmpty()) {
                $site->questions()->create([
                    'fact_key' => $key,
                    'question' => "We could not find {$article} {$label} in anything you gave us. What should we show on your website?",
                ]);
            } elseif ($distinct->count() > 1) {
                $site->questions()->create([
                    'fact_key' => $key,
                    'question' => "Your sources disagree about the {$label}. Which one is correct?",
                    'options'  => $distinct->map(fn (Fact $fact) => [
                        'value'  => $fact->value,
                        'source' => $fact->source?->label() ?? 'unknown source',
                    ])->all(),
                ]);
            }
        }

        // Everything that is not waiting on an answer is confirmed
        $open = $site->questions()->whereNull('answer')->pluck('fact_key')->all();

        $site->facts()
            ->where('status', 'pending')
            ->whereNotIn('key', $open)
            ->update(['status' => 'confirmed']);
    }

    // Save the owner's answer. Returns an error message, or null when it was saved.
    public function answer(Site $site, Question $question, string $choice, ?string $custom): ?string
    {
        $key = $question->fact_key;

        if ($choice === 'none') {
            DB::transaction(function () use ($site, $question, $key) {
                $site->facts()->where('key', $key)->update(['status' => 'rejected']);
                $question->update(['answer' => Question::NONE]);
            });

            return null;
        }

        if ($choice === 'custom') {
            $value = trim((string) $custom);

            if ($error = $this->invalid($key, $value)) {
                return $error;
            }

            DB::transaction(function () use ($site, $question, $key, $value) {
                $site->facts()->where('key', $key)->update(['status' => 'rejected']);
                $site->facts()->create([
                    'key'      => $key,
                    'value'    => $value,
                    'evidence' => 'Entered by the owner',
                    'status'   => 'confirmed',
                ]);
                $question->update(['answer' => $value]);
            });

            return null;
        }

        if (preg_match('/^option-(\d+)$/', $choice, $match) && isset($question->options[(int) $match[1]])) {
            $value  = $question->options[(int) $match[1]]['value'];
            $wanted = $this->normalize($key, $value);

            DB::transaction(function () use ($site, $question, $key, $wanted, $value) {
                $site->facts()->where('key', $key)->update(['status' => 'rejected']);

                foreach ($site->facts()->where('key', $key)->get() as $fact) {
                    if ($this->normalize($key, $fact->value) === $wanted) {
                        $fact->update(['status' => 'confirmed']);
                    }
                }

                $question->update(['answer' => $value]);
            });

            return null;
        }

        return 'Please choose one of the options.';
    }

    // Check a value the owner typed
    private function invalid(string $key, string $value): ?string
    {
        if ($value === '') {
            return 'Please type a value, or choose "Don\'t show this".';
        }

        return match ($key) {
            'email'   => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'That does not look like a valid email address.',
            'phone'   => $this->looksLikePhone($value) ? null : 'Please enter a valid phone number.',
            'address' => mb_strlen($value) >= 8 ? null : 'Please enter the full address.',
            default   => null,
        };
    }

    private function looksLikePhone(string $value): bool
    {
        $digits = strlen(preg_replace('/\D/', '', $value));

        return preg_match('/^[\d\s+\-().]+$/', $value) === 1 && $digits >= 7 && $digits <= 15;
    }

    // Make two spellings of the same value comparable
    private function normalize(string $key, string $value): string
    {
        if ($key === 'phone') {
            return substr(preg_replace('/\D/', '', $value), -10);
        }

        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)));
    }
}