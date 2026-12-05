@extends('layouts.app')

@section('title', 'Review ' . $site->business_name)

@section('content')
    <h1>Before we build your website</h1>
    <p class="muted">We never guess. If something is missing or two sources disagree, we ask you.</p>
        @if (session('status'))
        <div style="background:#fef2f2; color:#b91c1c; padding:10px 14px; border-radius:6px;">
            {{ session('status') }}
        </div>
    @endif

    @if ($questions->isEmpty())
        <div style="background:#ecfdf5; color:#065f46; padding:10px 14px; border-radius:6px;">
            All set. {{ $confirmed }} confirmed facts are ready to use.
        </div>

        @if ($hidden->isNotEmpty())
            <p class="muted">
                You chose not to show:
                {{ $hidden->map(fn ($key) => \App\Services\QuestionBuilder::SINGLE[$key] ?? $key)->implode(', ') }}.
            </p>
        @endif

                    @if ($site->sections()->exists())
            <a class="btn" href="{{ route('sites.edit', $site) }}">Edit my website</a>

            <form method="POST" action="{{ route('sites.generate', $site) }}"
                  onsubmit="return confirm('This rewrites the whole website and discards your edits. Continue?')">
                @csrf
                <button type="submit" style="background:#6b7280">Write it again from scratch</button>
            </form>
        @else
            <form method="POST" action="{{ route('sites.generate', $site) }}">
                @csrf
                <button type="submit">Write my website</button>
            </form>
        @endif
        
    @else
        <form method="POST" action="{{ route('sites.answer', $site) }}">
            @csrf

            @foreach ($questions as $q)
                <fieldset>
                    <legend>{{ $q->question }}</legend>

                    @foreach (($q->options ?? []) as $i => $option)
                        <label class="choice">
                            <input type="radio" name="answers[{{ $q->id }}][choice]" value="option-{{ $i }}"
                                {{ old("answers.{$q->id}.choice") === "option-{$i}" ? 'checked' : '' }}>
                            {{ $option['value'] }}
                            <span class="muted">(from {{ $option['source'] }})</span>
                        </label>
                    @endforeach

                    <label class="choice">
                        <input type="radio" name="answers[{{ $q->id }}][choice]" value="custom"
                            {{ old("answers.{$q->id}.choice") === 'custom' ? 'checked' : '' }}>
                        {{ $q->options ? 'None of these. I will type it:' : 'I will type it:' }}
                        <input type="text" name="answers[{{ $q->id }}][custom]" value="{{ old("answers.{$q->id}.custom") }}">
                    </label>

                    <label class="choice">
                        <input type="radio" name="answers[{{ $q->id }}][choice]" value="none"
                            {{ old("answers.{$q->id}.choice") === 'none' ? 'checked' : '' }}>
                        Don't show this on my website
                    </label>

                    @if ($errors->has("q{$q->id}"))
                        <div class="error">{{ $errors->first("q{$q->id}") }}</div>
                    @endif
                </fieldset>
            @endforeach

            <button type="submit">Save answers</button>
        </form>
    @endif

    <p><a href="{{ route('sites.show', $site) }}">Back to your sources</a></p>
@endsection