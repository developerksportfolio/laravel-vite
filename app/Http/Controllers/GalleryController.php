<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Routing\LocalizedRoutes;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(): View
    {
        return view('galleries.index', [
            'galleries' => Gallery::published()->visibleIn()->with('cover')->withCount('items')
                ->orderByDesc('taken_on')->orderByDesc('id')->paginate(12),
        ]);
    }

    public function show(Gallery $gallery): View
    {
        abort_unless($gallery->is_published || Gate::allows('manage-content'), 404);
        abort_unless($gallery->isVisibleIn(app()->getLocale()), 404);
        LocalizedRoutes::restrictTo($gallery->visibleLocales());

        return view('galleries.show', ['gallery' => $gallery->load('items')]);
    }
}
