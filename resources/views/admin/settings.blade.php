@extends('admin.layout')

@section('title', 'DataCX & SEO Settings')

@section('content')
    <div class="page-head">
        <div>
            <h1>Global DataCX &amp; SEO Settings</h1>
            <div class="help">Applies globally to all landing pages under this subdomain.</div>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.settings.update') }}" class="form-grid">
            @csrf

            <h2 style="margin:0;font-size:17px;color:var(--navy);">DataCX Form Integration (Global)</h2>

            <label class="checkbox-row">
                <input type="checkbox" name="datacx_enabled" value="1" {{ old('datacx_enabled', $settings['datacx_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                Enable DataCX form tracking across all landing pages
            </label>

            <div class="field">
                <label for="datacx_key">DataCX Authorization Key</label>
                <input id="datacx_key" type="text" name="datacx_key" value="{{ old('datacx_key', $settings['datacx_key'] ?? '') }}" placeholder="e.g. MXBkb0tCZmc1NUtIU3A5dFNHOTY4UnJHcmF1Og==">
                <div class="help">Paste the Basic token (with or without the <code>Basic </code> prefix). Every <code>&lt;form&gt;</code> on every landing page will automatically submit to DataCX using this key.</div>
            </div>

            <div class="field">
                <label for="datacx_endpoint">DataCX Track Endpoint</label>
                <input id="datacx_endpoint" type="url" name="datacx_endpoint" value="{{ old('datacx_endpoint', $settings['datacx_endpoint'] ?? 'https://cdp.d8a.cx/v1/track') }}" required>
            </div>

            <div class="field">
                <label for="datacx_event_name">Default Event Name</label>
                <input id="datacx_event_name" type="text" name="datacx_event_name" value="{{ old('datacx_event_name', $settings['datacx_event_name'] ?? 'landing_page_form_submitted') }}" required>
                <div class="help">You can also override this per form by adding <code>data-datacx-event="your_event_name"</code> on a <code>&lt;form&gt;</code> tag.</div>
            </div>

            <hr style="border:0;border-top:1px solid var(--line);width:100%;margin:6px 0;">

            <h2 style="margin:0;font-size:17px;color:var(--navy);">Dynamic robots.txt &amp; Sitemap</h2>

            <label class="checkbox-row">
                <input type="checkbox" name="robots_disallow_admin" value="1" {{ old('robots_disallow_admin', $settings['robots_disallow_admin'] ?? '1') === '1' ? 'checked' : '' }}>
                Disallow <code>/admin</code> in robots.txt
            </label>

            <div class="field">
                <label for="robots_txt_extra">Additional robots.txt Directives (optional)</label>
                <textarea id="robots_txt_extra" name="robots_txt_extra" placeholder="e.g. Disallow: /private/">{{ old('robots_txt_extra', $settings['robots_txt_extra'] ?? '') }}</textarea>
                <div class="help">Sitemap URL (<code>{{ url('/sitemap.xml') }}</code>) is appended automatically.</div>
            </div>

            <hr style="border:0;border-top:1px solid var(--line);width:100%;margin:6px 0;">

            <h2 style="margin:0;font-size:17px;color:var(--navy);">Admin Password (optional)</h2>

            <div class="field">
                <label for="new_password">New Password</label>
                <input id="new_password" type="password" name="new_password" placeholder="Leave blank to keep current password">
            </div>

            <div class="field">
                <label for="new_password_confirmation">Confirm New Password</label>
                <input id="new_password_confirmation" type="password" name="new_password_confirmation" placeholder="Confirm new password">
            </div>

            <div class="actions">
                <button type="submit" class="btn">Save Settings</button>
            </div>
        </form>
    </div>
@endsection
