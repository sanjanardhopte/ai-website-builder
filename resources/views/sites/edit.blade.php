@extends('layouts.app')

@section('title', 'Edit ' . $site->business_name)
@section('main_class', 'editor')

@section('content')
<div class="editor-left">
    <h1>Edit your website</h1>
    <p class="muted">
        <a href="{{ route('sites.preview', $site) }}" target="_blank">Open full preview</a> &middot;
        <a href="{{ route('sites.review', $site) }}">Back to review</a> &middot;
        <a href="{{ route('sites.show', $site) }}">Your sources</a>
    </p>

    @if (session('status')) <div class="ok">{{ session('status') }}</div> @endif
    @foreach ((array) session('warnings', []) as $warning)
        <div class="warn">{{ $warning }}</div>
    @endforeach

    <div class="sec">
        @if ($site->status === 'published')
            <h3>Your website is live</h3>
            <p><a href="{{ route('sites.public', $site->slug) }}" target="_blank">{{ route('sites.public', $site->slug) }}</a></p>
            <p class="muted">Changes you save go live straight away.</p>
            <form method="POST" action="{{ route('sites.unpublish', $site) }}">
                @csrf
                <button type="submit" class="small grey">Take it offline</button>
            </form>
        @else
            <h3>Not published yet</h3>
            <p class="muted">Only you can see it for now. Publishing gives it a public link.</p>
            <form method="POST" action="{{ route('sites.publish', $site) }}">
                @csrf
                <button type="submit">Publish my website</button>
            </form>
        @endif
    </div>

    @foreach ($sections as $section)
        @php($c = $section->content)
        @php($note = session('note'))

        <div class="sec" id="s{{ $section->id }}">
            <h3>{{ \App\Http\Controllers\EditorController::LABELS[$section->type] ?? ucfirst($section->type) }}</h3>

            @if ($note && $note['section'] == $section->id)
                <div class="{{ $note['kind'] }}">{{ $note['text'] }}</div>
                @foreach ($note['warnings'] ?? [] as $warning)
                    <div class="warn">{{ $warning }}</div>
                @endforeach
            @endif

            @if (old('_section') == $section->id && $errors->any())
                <div class="bad">
                    @foreach ($errors->all() as $message) <div>{{ $message }}</div> @endforeach
                </div>
            @endif

            <form method="POST" class="save" data-section="{{ $section->id }}"
                  action="{{ route('sections.update', [$site, $section]) }}">
                @csrf
                <input type="hidden" name="_section" value="{{ $section->id }}">

                @if ($section->type === 'hero')
                    <label>Headline</label>
                    <input type="text" name="headline" value="{{ old('headline', $c['headline'] ?? '') }}">
                    <label>Intro line</label>
                    <input type="text" name="subheadline" value="{{ old('subheadline', $c['subheadline'] ?? '') }}">

                @elseif ($section->type === 'about')
                    <label>About text (leave a blank line between paragraphs)</label>
                    <textarea name="paragraphs" rows="6">{{ old('paragraphs', implode("\n\n", $c['paragraphs'] ?? [])) }}</textarea>
                    <label>Highlights (one per line)</label>
                    <textarea name="highlights" rows="4">{{ old('highlights', implode("\n", $c['highlights'] ?? [])) }}</textarea>

                @elseif ($section->type === 'menu')
                    @php($rows = array_values((array) old('items', $c['items'] ?? [])))
                    <p class="muted">Name, description, price. Clear a name to remove an item. Use the empty rows at the bottom to add items.</p>
                    @for ($i = 0; $i < count($rows) + 3; $i++)
                        @php($row = $rows[$i] ?? [])
                        <div class="row">
                            <input type="text" name="items[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}">
                            <input type="text" name="items[{{ $i }}][description]" value="{{ $row['description'] ?? '' }}">
                            <input type="text" class="price" name="items[{{ $i }}][price]" value="{{ $row['price'] ?? '' }}">
                        </div>
                    @endfor

                @elseif ($section->type === 'services')
                    <label>Services (one per line)</label>
                    <textarea name="services" rows="5">{{ old('services', implode("\n", $c['services'] ?? [])) }}</textarea>
                    <label>Specialties (one per line)</label>
                    <textarea name="specialties" rows="5">{{ old('specialties', implode("\n", $c['specialties'] ?? [])) }}</textarea>

                @elseif ($section->type === 'hours')
                    @php($rows = array_values((array) old('rows', $c['rows'] ?? [])))
                    <p class="muted">Day, then hours. Clear the hours to remove a row.</p>
                    @for ($i = 0; $i < count($rows) + 2; $i++)
                        @php($row = $rows[$i] ?? [])
                        <div class="row">
                            <input type="text" name="rows[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}">
                            <input type="text" name="rows[{{ $i }}][value]" value="{{ $row['value'] ?? '' }}">
                        </div>
                    @endfor

                @elseif ($section->type === 'contact')
                    <p class="muted">These are details you give us. Saving them also updates your confirmed facts.</p>
                    <label>Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $c['phone'] ?? '') }}">
                    <label>Email</label>
                    <input type="text" name="email" value="{{ old('email', $c['email'] ?? '') }}">
                    <label>Address</label>
                    <input type="text" name="address" value="{{ old('address', $c['address'] ?? '') }}">
                    <label>Area, if you have no street address</label>
                    <input type="text" name="location" value="{{ old('location', $c['location'] ?? '') }}">
                @endif

                <button type="submit" class="small">Save this section</button>
                <span class="dirty">Unsaved changes</span>
            </form>

            <form method="POST" class="regen" data-section="{{ $section->id }}"
                  action="{{ route('sections.regenerate', [$site, $section]) }}"
                  @unless (in_array($section->type, ['hero', 'about']))
                      onsubmit="return confirm('Reset this section from your confirmed facts? Your edits to it will be lost.')"
                  @endunless>
                @csrf

                @if (in_array($section->type, ['hero', 'about']))
                    <label>How should it sound? (optional, for example "casual and friendly")</label>
                    <input type="text" name="instruction" maxlength="200">
                    <button type="submit" class="small grey">Rewrite this section</button>
                @else
                    <button type="submit" class="small grey">Reset from my confirmed facts</button>
                @endif
            </form>
        </div>
    @endforeach
</div>

<div class="editor-right">
    <p class="muted" style="margin-top:0">Live preview of your website</p>
    <iframe src="{{ route('sites.preview', ['site' => $site, 'embed' => 1]) }}" title="Website preview"></iframe>
</div>

<script>
    // Mark a section as having unsaved edits
    document.querySelectorAll('form.save').forEach(function (form) {
        var badge = form.querySelector('.dirty');
        form.addEventListener('input', function () {
            form.dataset.dirty = '1';
            if (badge) badge.style.display = 'inline';
        });
    });

    // Warn before leaving the page with unsaved edits
    window.addEventListener('beforeunload', function (e) {
        if (document.querySelector('form.save[data-dirty="1"]:not([data-submitting])')) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (e.defaultPrevented) return;   // the user pressed Cancel on a confirm box

            // Rewriting replaces what is typed in that section, so check first
            if (form.classList.contains('regen')) {
                var saveForm = document.querySelector('form.save[data-section="' + form.dataset.section + '"]');
                if (saveForm && saveForm.dataset.dirty === '1' &&
                    !confirm('You have unsaved edits in this section. Rewriting will replace them. Continue?')) {
                    e.preventDefault();
                    return;
                }
            }

            form.dataset.submitting = '1';
            var button = form.querySelector('button[type=submit]');
            if (button) { button.disabled = true; button.textContent = 'Working...'; }
        });
    });

    // If the browser restores this page from its back/forward cache, start fresh
    window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });

    // Make sure a message or error is on screen
    var first = document.querySelector('.sec .bad, .sec .ok');
    if (first && !location.hash) first.scrollIntoView({ block: 'center' });
</script>
@endsection