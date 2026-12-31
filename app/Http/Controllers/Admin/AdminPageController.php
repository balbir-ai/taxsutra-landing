<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminPageController extends Controller
{
    private const RESERVED_SLUGS = [
        'admin',
        'login',
        'logout',
        'sitemap.xml',
        'robots.txt',
        'up',
        'datacx-bridge.js',
        'datacx-track',
    ];

    public function index(): View
    {
        $pages = Page::orderByDesc('updated_at')->get();

        return view('admin.pages.index', compact('pages'));
    }

    public function create(): View
    {
        return view('admin.pages.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file_name' => ['nullable', 'string', 'max:255'],
            'html_file' => ['required', 'file', 'mimes:html,htm,txt', 'max:10240'],
            'is_home' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'include_in_sitemap' => ['nullable', 'boolean'],
        ]);

        $slug = $this->normalizeSlug($validated['file_name'] ?: $validated['title']);

        if ($slug === '' || in_array($slug, self::RESERVED_SLUGS, true)) {
            return back()
                ->withErrors(['file_name' => 'Please choose a valid, non-reserved file name / slug.'])
                ->withInput();
        }

        if (Page::where('slug', $slug)->exists()) {
            return back()
                ->withErrors(['file_name' => "A page with slug '{$slug}' already exists."])
                ->withInput();
        }

        $fileName = $slug . '.html';
        $this->ensurePagesDirectory();

        $contents = file_get_contents($request->file('html_file')->getRealPath());
        File::put(base_path('pages' . DIRECTORY_SEPARATOR . $fileName), $contents);

        $isHome = $request->boolean('is_home') || $slug === 'home';
        if ($isHome) {
            Page::where('is_home', true)->update(['is_home' => false]);
        }

        Page::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'is_home' => $isHome,
            'file_name' => $fileName,
            'is_published' => $request->boolean('is_published'),
            'include_in_sitemap' => $request->boolean('include_in_sitemap'),
        ]);

        return redirect()
            ->route('admin.pages.index')
            ->with('status', $isHome
                ? "Home page '/' created in pages/{$fileName}."
                : "Landing page '/{$slug}' created in pages/{$fileName}.");
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.edit', compact('page'));
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'file_name' => ['required', 'string', 'max:255'],
            'html_file' => ['nullable', 'file', 'mimes:html,htm,txt', 'max:10240'],
            'is_home' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'include_in_sitemap' => ['nullable', 'boolean'],
        ]);

        $newSlug = $this->normalizeSlug($validated['file_name']);

        if ($newSlug === '' || in_array($newSlug, self::RESERVED_SLUGS, true)) {
            return back()
                ->withErrors(['file_name' => 'Please choose a valid, non-reserved file name / slug.'])
                ->withInput();
        }

        $duplicate = Page::where('slug', $newSlug)
            ->where('id', '!=', $page->id)
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors(['file_name' => "Another page already uses slug '{$newSlug}'."])
                ->withInput();
        }

        $this->ensurePagesDirectory();
        $oldPath = $page->filePath();
        $newFileName = $newSlug . '.html';
        $newPath = base_path('pages' . DIRECTORY_SEPARATOR . $newFileName);

        if ($request->hasFile('html_file')) {
            $contents = file_get_contents($request->file('html_file')->getRealPath());
            File::put($newPath, $contents);
            if ($oldPath !== $newPath && File::exists($oldPath)) {
                File::delete($oldPath);
            }
        } elseif ($oldPath !== $newPath && File::exists($oldPath)) {
            File::move($oldPath, $newPath);
        }

        $isHome = $request->boolean('is_home');
        if ($isHome) {
            Page::where('id', '!=', $page->id)->where('is_home', true)->update(['is_home' => false]);
        }

        $page->update([
            'title' => $validated['title'],
            'slug' => $newSlug,
            'is_home' => $isHome,
            'file_name' => $newFileName,
            'is_published' => $request->boolean('is_published'),
            'include_in_sitemap' => $request->boolean('include_in_sitemap'),
        ]);

        return redirect()
            ->route('admin.pages.index')
            ->with('status', "Landing page '/{$newSlug}' updated.");
    }

    public function destroy(Page $page): RedirectResponse
    {
        $path = $page->filePath();
        if (File::exists($path)) {
            File::delete($path);
        }

        $slug = $page->slug;
        $page->delete();

        return redirect()
            ->route('admin.pages.index')
            ->with('status', "Landing page '/{$slug}' deleted.");
    }

    private function normalizeSlug(string $raw): string
    {
        $withoutExt = preg_replace('/\.(html?|HTML?)$/', '', trim($raw));
        return Str::slug($withoutExt);
    }

    private function ensurePagesDirectory(): void
    {
        $dir = base_path('pages');
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
    }
}
