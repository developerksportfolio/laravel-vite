<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PageController as PublicPageController;
use App\Http\Requests\Admin\PageRequest;
use App\Models\Page;
use App\Support\ImageUpload;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Die festen Inhaltsseiten (Impressum, AGB …) – bearbeiten, nicht anlegen oder löschen.
 */
class PageController extends Controller
{
    public function index(): View
    {
        $pages = Page::query()->whereIn('slug', PublicPageController::SLUGS)->get()->keyBy('slug');

        return view('admin.pages.index', ['slugs' => PublicPageController::SLUGS, 'pages' => $pages]);
    }

    public function edit(string $slug): View
    {
        return view('admin.pages.edit', ['page' => $this->page($slug)]);
    }

    public function update(PageRequest $request, string $slug): RedirectResponse
    {
        $page = $this->page($slug);
        $page->fill($request->safe()->except(['image', 'image_remove']));
        $page->image_path = ImageUpload::replace($page->image_path, $request->file('image'), $request->boolean('image_remove'), 'seiten');
        $page->save();

        return redirect()->route('admin.pages.index')->with('status', __('common.saved'));
    }

    private function page(string $slug): Page
    {
        abort_unless(in_array($slug, PublicPageController::SLUGS, true), 404);

        return Page::firstOrCreate(['slug' => $slug], ['title' => [Locale::DEFAULT => Str::headline(str_replace('-', ' ', $slug))]]);
    }
}
