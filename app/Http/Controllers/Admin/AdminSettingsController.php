<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminSettingsController extends Controller
{
    public function edit(): View
    {
        $settings = Setting::allAsMap();

        return view('admin.settings', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'datacx_enabled' => ['nullable', 'boolean'],
            'datacx_key' => ['nullable', 'string', 'max:500'],
            'datacx_endpoint' => ['required', 'url', 'max:500'],
            'datacx_event_name' => ['required', 'string', 'max:120'],
            'robots_disallow_admin' => ['nullable', 'boolean'],
            'robots_txt_extra' => ['nullable', 'string', 'max:2000'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        Setting::setValue('datacx_enabled', $request->boolean('datacx_enabled') ? '1' : '0');
        Setting::setValue('datacx_key', trim((string) ($validated['datacx_key'] ?? '')));
        Setting::setValue('datacx_endpoint', trim($validated['datacx_endpoint']));
        Setting::setValue('datacx_event_name', trim($validated['datacx_event_name']));
        Setting::setValue('robots_disallow_admin', $request->boolean('robots_disallow_admin') ? '1' : '0');
        Setting::setValue('robots_txt_extra', trim((string) ($validated['robots_txt_extra'] ?? '')));

        if (!empty($validated['new_password'])) {
            $request->user()->update([
                'password' => Hash::make($validated['new_password']),
            ]);
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Global DataCX & SEO settings saved.');
    }
}
