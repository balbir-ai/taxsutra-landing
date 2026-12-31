<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class LandingPageController extends Controller
{
    public function home(): Response|RedirectResponse
    {
        $homePage = Page::where('is_home', true)
            ->where('is_published', true)
            ->first()
            ?? Page::where('slug', 'home')
                ->where('is_published', true)
                ->first();

        if ($homePage && File::exists($homePage->filePath())) {
            return $this->renderPage($homePage);
        }

        return redirect()->route('admin.pages.index');
    }

    public function show(string $slug): Response
    {
        $page = Page::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        if (!File::exists($page->filePath())) {
            abort(404);
        }

        return $this->renderPage($page);
    }

    private function renderPage(Page $page): Response
    {
        $html = File::get($page->filePath());

        if ($this->isDataCxActive()) {
            $scriptTag = '<script src="/datacx-bridge.js" defer></script>';
            if (stripos($html, '</body>') !== false) {
                $html = preg_replace('/<\/body>/i', $scriptTag . "\n</body>", $html, 1);
            } else {
                $html .= "\n" . $scriptTag;
            }
        }

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    private function isDataCxActive(): bool
    {
        return Setting::getValue('datacx_enabled', '1') === '1'
            && trim((string) Setting::getValue('datacx_key', '')) !== '';
    }
}
