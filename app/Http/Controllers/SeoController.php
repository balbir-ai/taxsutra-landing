<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $pages = Page::where('is_published', true)
            ->where('include_in_sitemap', true)
            ->orderByDesc('updated_at')
            ->get();

        $xml = view('seo.sitemap', compact('pages'))->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
        ];

        if (Setting::getValue('robots_disallow_admin', '1') === '1') {
            $lines[] = 'Disallow: /admin';
        }

        $extra = trim((string) Setting::getValue('robots_txt_extra', ''));
        if ($extra !== '') {
            $lines[] = $extra;
        }

        $lines[] = 'Sitemap: ' . url('/sitemap.xml');

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
