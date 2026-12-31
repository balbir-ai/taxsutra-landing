<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LandingCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        $testFile = base_path('pages' . DIRECTORY_SEPARATOR . 'direct-tax-research.html');
        if (File::exists($testFile)) {
            File::delete($testFile);
        }

        parent::tearDown();
    }

    public function test_admin_can_upload_page_configure_datacx_and_generate_sitemap_and_robots(): void
    {
        $admin = User::factory()->create();

        // 1. Configure global DataCX key
        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'datacx_enabled' => '1',
                'datacx_key' => 'MXBkb0tCZmc1NUtIU3A5dFNHOTY4UnJHcmF1Og==',
                'datacx_endpoint' => 'https://cdp.d8a.cx/v1/track',
                'datacx_event_name' => 'contact_us_form_submitted',
                'robots_disallow_admin' => '1',
            ])
            ->assertRedirect(route('admin.settings.edit'));

        // 2. Upload HTML landing page
        $html = '<!DOCTYPE html><html><head><title>Direct Tax</title></head><body><form id="leadForm"><input name="email" type="email" required><button type="submit">Send</button></form></body></html>';
        $file = UploadedFile::fake()->createWithContent('dtaa.html', $html);

        $this->actingAs($admin)
            ->post(route('admin.pages.store'), [
                'title' => 'Direct Tax Research',
                'file_name' => 'direct-tax-research',
                'html_file' => $file,
                'is_published' => '1',
                'include_in_sitemap' => '1',
            ])
            ->assertRedirect(route('admin.pages.index'));

        $this->assertFileExists(base_path('pages' . DIRECTORY_SEPARATOR . 'direct-tax-research.html'));
        $this->assertDatabaseHas('pages', [
            'title' => 'Direct Tax Research',
            'slug' => 'direct-tax-research',
            'file_name' => 'direct-tax-research.html',
        ]);

        // 3. Public landing page renders HTML + injected DataCX bridge
        $response = $this->get('/direct-tax-research');
        $response->assertOk();
        $response->assertSee('datacx-bridge.js', false);

        // 4. DataCX bridge script sends pageview, CTA/button clicks, and forms without credentials:include
        $bridge = $this->get('/datacx-bridge.js');
        $bridge->assertOk();
        $bridge->assertSee('https://cdp.d8a.cx/v1/track', false);
        $bridge->assertSee('https://cdp.d8a.cx/v1/page', false);
        $bridge->assertSee('cta_clicked', false);
        $bridge->assertSee('button_clicked', false);
        $bridge->assertSee("credentials: 'omit'", false);
        $bridge->assertSee('/datacx-track', false);
        $bridge->assertSee("form.getAttribute('id')", false);

        // 4b. /datacx-track proxies to DataCX endpoint with global Basic key
        Http::fake([
            'https://cdp.d8a.cx/v1/track' => Http::response(['status' => 'ok'], 200),
        ]);

        $rawPayload = '{"properties":{"email":"test@taxsutra.com"},"event":"leadForm","type":"track","context":{"campaign":{}},"anonymousId":"3d4fd1c8-3dbf-4603-ba76-164402b29d55","sentAt":"2026-12-21T12:00:00.000Z"}';

        $this->call('POST', '/datacx-track', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], $rawPayload)->assertOk()->assertJson(['ok' => true, 'upstream_status' => 200]);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://cdp.d8a.cx/v1/track'
                && str_contains($request->body(), '"campaign":{}')
                && $request->hasHeader('authorization', 'Basic MXBkb0tCZmc1NUtIU3A5dFNHOTY4UnJHcmF1Og==')
                && $request->hasHeader('anonymousid', base64_encode('3d4fd1c8-3dbf-4603-ba76-164402b29d55'));
        });

        // 4c. Raw DataCX write key is automatically base64-encoded with trailing colon
        Setting::setValue('datacx_key', '1pdoKBfg55KHSp9tSG968RrGrau');

        $this->postJson('/datacx-track', [
            'properties' => ['email' => 'raw@taxsutra.com'],
            'event' => 'contact_us_form_submitted',
            'type' => 'track',
            'anonymousId' => '3d4fd1c8-3dbf-4603-ba76-164402b29d55',
            'sentAt' => '2026-12-21T12:00:00.000Z',
        ])->assertOk()->assertJson(['ok' => true]);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://cdp.d8a.cx/v1/track'
                && $request->hasHeader('authorization', 'Basic MXBkb0tCZmc1NUtIU3A5dFNHOTY4UnJHcmF1Og==');
        });

        // 5. Dynamic sitemap.xml includes the page
        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $sitemap->assertSee('/direct-tax-research');

        // 6. Dynamic robots.txt includes Disallow /admin and Sitemap URL
        $robots = $this->get('/robots.txt');
        $robots->assertOk();
        $robots->assertSee('Disallow: /admin');
        $robots->assertSee('Sitemap:');

        // 6b. Setting page as Home Page serves it at '/' and updates sitemap
        $page = Page::where('slug', 'direct-tax-research')->firstOrFail();
        $this->actingAs($admin)
            ->put(route('admin.pages.update', $page), [
                'title' => 'Direct Tax Research',
                'file_name' => 'direct-tax-research',
                'is_home' => '1',
                'is_published' => '1',
                'include_in_sitemap' => '1',
            ])
            ->assertRedirect(route('admin.pages.index'));

        $this->get('/')->assertOk()->assertSee('datacx-bridge.js', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('<priority>1.0</priority>', false);

        // 7. Deleting the page removes the file and removes from sitemap
        $this->actingAs($admin)
            ->delete(route('admin.pages.destroy', $page))
            ->assertRedirect(route('admin.pages.index'));

        $this->assertFileDoesNotExist(base_path('pages' . DIRECTORY_SEPARATOR . 'direct-tax-research.html'));
        $this->get('/sitemap.xml')->assertDontSee('/direct-tax-research');
    }
}
