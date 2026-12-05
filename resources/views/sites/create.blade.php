@extends('layouts.app')

@section('title', 'Build my website')

@section('content')
    <h1>Build my website</h1>
    <p class="muted">Tell us what you have. We only use what you give us, and we'll ask if anything is unclear.</p>

    <form method="POST" action="{{ route('sites.store') }}" enctype="multipart/form-data">
        @csrf

        <label for="business_name">Business name *</label>
        <input type="text" id="business_name" name="business_name" value="{{ old('business_name') }}">
        @error('business_name') <div class="error">{{ $message }}</div> @enderror

        <label for="city">City *</label>
        <input type="text" id="city" name="city" value="{{ old('city') }}">
        @error('city') <div class="error">{{ $message }}</div> @enderror

        <label for="google_business_url">Google Business listing link (optional)</label>
        <input type="url" id="google_business_url" name="google_business_url" value="{{ old('google_business_url') }}">
        @error('google_business_url') <div class="error">{{ $message }}</div> @enderror

        <label for="social_links">Website and social media links (optional, one per line)</label>
        <textarea id="social_links" name="social_links" >{{ old('social_links') }}</textarea>
        @error('social_links') <div class="error">{{ $message }}</div> @enderror

        <label for="notes">Anything else we should know (optional)</label>
        <textarea id="notes" name="notes" >{{ old('notes') }}</textarea>
        @error('notes') <div class="error">{{ $message }}</div> @enderror

        <label for="files">Files: PDFs, price lists, photos (optional)</label>
        <input type="file" id="files" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp">
        <div class="muted">Up to 10 files, 10 MB each.</div>
        @error('files') <div class="error">{{ $message }}</div> @enderror
        @foreach ($errors->get('files.*') as $messages)
            @foreach ($messages as $message)
                <div class="error">{{ $message }}</div>
            @endforeach
        @endforeach

        <button type="submit">Continue</button>
    </form>
@endsection