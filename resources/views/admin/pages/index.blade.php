@extends('admin.layout')

@section('title', 'Landing Pages')

@section('content')
    <div class="page-head">
        <div>
            <h1>Landing Pages</h1>
            <div class="help">Uploaded HTML files are stored in <code>pages/</code> and served at <code>{{ url('/') }}/&lt;file-name&gt;</code>.</div>
        </div>
        <a href="{{ route('admin.pages.create') }}" class="btn">+ Add New Page</a>
    </div>

    <div class="card">
        @if ($pages->isEmpty())
            <p style="margin:0;color:var(--muted);">No landing pages yet. Click <strong>Add New Page</strong> to upload your first HTML file.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Live URL</th>
                        <th>File</th>
                        <th>Status</th>
                        <th>Sitemap</th>
                        <th>Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pages as $page)
                        <tr>
                            <td>
                                <strong>{{ $page->title }}</strong>
                                @if ($page->is_home)
                                    <span class="badge green" style="margin-left:6px;">HOME</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ $page->publicUrl() }}" target="_blank">{{ $page->is_home ? '/' : '/' . $page->slug }} ↗</a>
                            </td>
                            <td><code>pages/{{ $page->file_name }}</code></td>
                            <td>
                                @if ($page->is_published)
                                    <span class="badge green">Published</span>
                                @else
                                    <span class="badge gray">Draft</span>
                                @endif
                            </td>
                            <td>
                                @if ($page->include_in_sitemap)
                                    <span class="badge green">Included</span>
                                @else
                                    <span class="badge gray">Excluded</span>
                                @endif
                            </td>
                            <td>{{ $page->updated_at->format('d M Y, H:i') }}</td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('admin.pages.edit', $page) }}" class="btn secondary sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" onsubmit="return confirm('Delete this page and its HTML file?');" style="margin:0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn danger sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
