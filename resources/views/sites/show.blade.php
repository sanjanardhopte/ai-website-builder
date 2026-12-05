@extends('layouts.app')

@section('title', $site->business_name)

@section('content')
    @php
        $waiting = $site->sources->where('status', 'pending')->count()
            + $site->sources->where('status', 'ok')->whereNull('extracted_at')->count();
        $shown = $site->facts->where('status', '!=', 'rejected');
    @endphp

    <h1>{{ $site->business_name }}</h1>
    <p class="muted">{{ $site->city }} &middot; Status: {{ $site->status }}</p>

    @if (session('status'))
        <div class="ok">{{ session('status') }}</div>
    @endif

    <h3>What we received</h3>

    @if ($site->sources->isEmpty())
        <p class="muted">You didn't add any links or files. You can add details below, or continue and we'll ask for the essentials.</p>
    @else
        <table>
            <colgroup>
                <col style="width: 14%">
                <col style="width: 34%">
                <col style="width: 52%">
            </colgroup>
            <tr><th>Type</th><th>Item</th><th>Status</th></tr>
            @foreach ($site->sources as $source)
                <tr>
                    <td>{{ $source->type }}</td>
                    <td>{{ $source->label() }}</td>
                    <td>
                        {{ $source->status }}
                        @if ($source->error)
                            <div class="error">{{ $source->error }}</div>
                        @endif
                        @if ($source->raw_text && $source->type !== 'manual')
                            <details>
                                <summary class="muted">{{ number_format(mb_strlen($source->raw_text)) }} characters read</summary>
                                <div class="muted preview">{{ \Illuminate\Support\Str::limit($source->raw_text, 1500) }}</div>
                            </details>
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($site->sources->where('status', 'pending')->count() > 0)
        <form method="POST" action="{{ route('sites.process', $site) }}">
            @csrf
            <button type="submit">Read my sources</button>
        </form>
    @endif

    @if ($site->sources->where('status', 'ok')->whereNull('extracted_at')->count() > 0)
        <form method="POST" action="{{ route('sites.extract', $site) }}">
            @csrf
            <button type="submit">Find facts in my sources</button>
        </form>
    @endif

    <details style="margin-top:18px" @if ($errors->has('notes')) open @endif>
        <summary><strong>Add more details</strong> <span class="muted">(paste text from a blocked site, a menu, or anything else)</span></summary>
        <form method="POST" action="{{ route('sites.notes', $site) }}">
            @csrf
            <textarea name="notes" rows="5">{{ old('notes') }}</textarea>
            @error('notes') <div class="error">{{ $message }}</div> @enderror
            <button type="submit" class="small">Add these details</button>
        </form>
    </details>

    @if ($shown->isNotEmpty())
        <h3>What we found ({{ $shown->count() }} facts)</h3>
        <p class="muted">Every item below was found in your sources. Nothing was added by the AI. Next we'll check for anything missing or conflicting.</p>

        @foreach ($shown->groupBy('key') as $key => $facts)
            <h4>{{ ucfirst(str_replace('_', ' ', $key)) }}</h4>
            <ul>
                @foreach ($facts as $fact)
                    <li>
                        {{ $fact->value }}
                        <span class="muted">({{ $fact->source ? 'from ' . $fact->source->label() : 'entered by you' }})</span>
                    </li>
                @endforeach
            </ul>
        @endforeach
    @endif

    @if ($waiting === 0)
        <p><a class="btn" href="{{ route('sites.review', $site) }}">Continue to review</a></p>
    @endif

    @if ($site->sections()->exists())
        <p><a href="{{ route('sites.edit', $site) }}">Edit my website</a></p>
    @endif

    <p><a href="{{ route('sites.create') }}">Start another site</a></p>
@endsection