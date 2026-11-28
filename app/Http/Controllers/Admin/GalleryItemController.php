<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GalleryItemType;
use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Support\ImageUpload;
use App\Support\TranslatedRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GalleryItemController extends Controller
{
    public function storePhotos(Request $request, Gallery $gallery): RedirectResponse
    {
        $request->validate([
            'photos' => ['required', 'array', 'max:20'],
            'photos.*' => ImageUpload::rules(true),
        ], [], ['photos' => __('admin.galleries.photos'), 'photos.*' => __('admin.galleries.photo')]);

        $order = (int) $gallery->items()->max('sort_order');
        foreach ($request->file('photos') as $file) {
            $gallery->items()->create([
                'type' => GalleryItemType::Photo,
                'path' => ImageUpload::store($file, 'galerie', field: 'photos'),
                'sort_order' => ++$order,
            ]);
        }

        return back()->with('status', trans_choice('admin.galleries.photos_uploaded', count($request->file('photos'))));
    }

    public function storeVideo(Request $request, Gallery $gallery): RedirectResponse
    {
        $request->merge(TranslatedRules::normalize($request->all(), ['caption']));
        $data = $request->validate([
            'url' => ['required', 'url', 'starts_with:https://', 'max:500'],
            ...TranslatedRules::for('caption', ['nullable', 'string', 'max:255']),
        ], [], ['url' => __('admin.galleries.video_url'), ...TranslatedRules::attributes('caption', (string) __('admin.galleries.caption'))]);

        $gallery->items()->create($data + [
            'type' => GalleryItemType::Video,
            'sort_order' => (int) $gallery->items()->max('sort_order') + 1,
        ]);

        return back()->with('status', __('admin.galleries.video_added'));
    }

    public function update(Request $request, Gallery $gallery, GalleryItem $item): RedirectResponse
    {
        $request->merge(TranslatedRules::normalize($request->all(), ['caption']));
        $item->update($request->validate([
            ...TranslatedRules::for('caption', ['nullable', 'string', 'max:255']),
            'sort_order' => ['required', 'integer', 'min:0'],
        ], [], TranslatedRules::attributes('caption', (string) __('admin.galleries.caption'))));

        return back()->with('status', __('common.saved'));
    }

    public function destroy(Gallery $gallery, GalleryItem $item): RedirectResponse
    {
        ImageUpload::delete($item->path);
        $item->delete();

        return back()->with('status', __('admin.galleries.item_removed'));
    }
}
