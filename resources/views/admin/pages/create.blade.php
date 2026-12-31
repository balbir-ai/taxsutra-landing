@extends('admin.layout')

@section('title', 'Add New Page')

@section('content')
    <div class="page-head">
        <h1>Add New Landing Page</h1>
        <a href="{{ route('admin.pages.index') }}" class="btn secondary">← Back to Pages</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.pages.store') }}" enctype="multipart/form-data" class="form-grid">
            @csrf

            <div class="field">
                <label for="title">Page Title *</label>
                <input id="title" type="text" name="title" value="{{ old('title') }}" placeholder="e.g. Direct Tax Research" required>
            </div>

            <div class="field">
                <label for="file_name">File Name / URL Slug</label>
                <input id="file_name" type="text" name="file_name" value="{{ old('file_name') }}" placeholder="e.g. direct-tax-research">
                <div class="help">
                    Creates <code>pages/&lt;file-name&gt;.html</code> and publishes at <code>{{ url('/') }}/&lt;file-name&gt;</code>. Leave blank to auto-generate from title.
                </div>
            </div>

            <div class="field">
                <label for="html_file">HTML File *</label>
                <input id="html_file" type="file" name="html_file" accept=".html,.htm" required>
                <div class="help">Upload a standalone HTML file. Global DataCX form tracking is injected automatically when enabled in Settings.</div>
            </div>

            <label class="checkbox-row">
                <input type="checkbox" name="is_home" value="1" {{ old('is_home') ? 'checked' : '' }}>
                Set as Home Page (<code>{{ url('/') }}/</code>)
            </label>

            <label class="checkbox-row">
                <input type="checkbox" name="is_published" value="1" {{ old('is_published', '1') ? 'checked' : '' }}>
                Publish page immediately
            </label>

            <label class="checkbox-row">
                <input type="checkbox" name="include_in_sitemap" value="1" {{ old('include_in_sitemap', '1') ? 'checked' : '' }}>
                Include in dynamic sitemap.xml
            </label>

            <div class="actions">
                <button type="submit" class="btn">Upload &amp; Generate Page</button>
                <a href="{{ route('admin.pages.index') }}" class="btn secondary">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const title = document.getElementById('title');
            const slug = document.getElementById('file_name');
            let touched = slug.value.trim().length > 0;
            slug.addEventListener('input', () => { touched = slug.value.trim().length > 0; });
            title.addEventListener('input', () => {
                if (touched) return;
                slug.value = title.value
                    .toLowerCase()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .trim()
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');
            });
        })();
    </script>
@endsection
