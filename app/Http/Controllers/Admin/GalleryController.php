<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GalleryRequest;
use App\Models\Gallery;
use App\Support\ImageUpload;
use App\Support\Like;
use App\Support\TranslatedQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        return view('admin.galleries.index', [
            'galleries' => Gallery::query()->withCount('items')
                ->when($q !== '', fn ($query) => TranslatedQuery::whereLike($query, 'title', Like::contains($q), 'and'))
                ->orderByDesc('taken_on')->orderByDesc('id')->paginate(20)->withQueryString(),
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.galleries.form', ['gallery' => new Gallery(['is_published' => true])]);
    }

    public function store(GalleryRequest $request): RedirectResponse
    {
        $gallery = Gallery::create($request->validated());

        return redirect()->route('admin.galleries.edit', $gallery)->with('status', __('admin.galleries.saved_add_photos'));
    }

    public function edit(Gallery $gallery): View
    {
        return view('admin.galleries.form', ['gallery' => $gallery->load('items')]);
    }

    public function update(GalleryRequest $request, Gallery $gallery): RedirectResponse
    {
        $gallery->update($request->validated());

        return redirect()->route('admin.galleries.edit', $gallery)->with('status', __('common.saved'));
    }

    public function destroy(Gallery $gallery): RedirectResponse
    {
        foreach ($gallery->items as $item) {
            ImageUpload::delete($item->path);
        }
        $gallery->delete();

        return redirect()->route('admin.galleries.index')->with('status', __('common.deleted'));
    }
}
