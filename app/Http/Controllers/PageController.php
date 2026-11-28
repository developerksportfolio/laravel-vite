<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Routing\LocalizedRoutes;
use App\Support\Locale;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PageController extends Controller
{
    public const SLUGS = ['ueber-uns', 'agb', 'impressum', 'datenschutz', 'downloads', 'partner', 'links'];

    public function __invoke(string $page): View
    {
        // Die Adresse ist übersetzt (/en/about-us), in der Datenbank steht der deutsche Slug.
        $slug = LocalizedRoutes::germanSegment($page) ?? abort(404);
        $model = Page::findBySlug($slug) ?? abort(404);
        abort_unless($model->is_published || Gate::allows('manage-content'), 404);
        abort_unless($model->isVisibleIn(app()->getLocale()), 404);
        LocalizedRoutes::restrictTo(in_array($model->slug, Page::ALWAYS_VISIBLE, true) ? Locale::SUPPORTED : $model->visibleLocales());

        return view('pages.show', ['page' => $model]);
    }
}
