@extends('admin.layout')

@section('title', 'Edit Page')

@section('content')
    <div class="page-head">
        <h1>Edit Landing Page</h1>
        <div class="actions">
            <a href="{{ $page->publicUrl() }}" target="_blank" class="btn secondary">View Live Page ↗</a>
            <a href="{{ route('admin.pages.index') }}" class="btn secondary">← Back to Pages</a>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.pages.update', $page) }}" enctype="multipart/form-data" class="form-grid">
            @csrf
            @method('PUT')

            <div class="field">
                <label for="title">Page Title *</label>
                <input id="title" type="text" name="title" value="{{ old('title', $page->title) }}" required>
            </div>

            <div class="field">
                <label for="file_name">File Name / URL Slug *</label>
                <input id="file_name" type="text" name="file_name" value="{{ old('file_name', $page->slug) }}" required>
                <div class="help">
                    Current file: <code>pages/{{ $page->file_name }}</code> · URL: <code>{{ $page->publicUrl() }}</code>
                </div>
            </div>

            <div class="field">
                <label for="html_file">Replace HTML File (optional)</label>
                <input id="html_file" type="file" name="html_file" accept=".html,.htm">
                <div class="help">Leave empty to keep the existing HTML file.</div>
            </div>

            <label class="checkbox-row">
                <input type="checkbox" name="is_home" value="1" {{ old('is_home', $page->is_home) ? 'checked' : '' }}>
                Set as Home Page (<code>{{ url('/') }}/</code>)
            </label>

            <label class="checkbox-row">
                <input type="checkbox" name="is_published" value="1" {{ old('is_published', $page->is_published) ? 'checked' : '' }}>
                Published
            </label>

            <label class="checkbox-row">
                <input type="checkbox" name="include_in_sitemap" value="1" {{ old('include_in_sitemap', $page->include_in_sitemap) ? 'checked' : '' }}>
                Include in dynamic sitemap.xml
            </label>

            <div class="actions">
                <button type="submit" class="btn">Save Changes</button>
                <a href="{{ route('admin.pages.index') }}" class="btn secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
