<?php

namespace App\Support;

use App\Http\Controllers\PageController;
use App\Models\Page;

/**
 * Feste Inhaltsseiten, die in der aktiven Sprache verlinkt werden dürfen (Footer, Navigation).
 * Ausgeblendet ist nur eine Seite, die es gibt und deren Häkchen für die Sprache aus ist; Rechtsseiten nie.
 */
final class VisiblePages
{
    /** @return list<string> */
    public static function slugs(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $cacheKey = "visible_pages.{$locale}";
        $cached = request()->attributes->get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $hidden = Page::query()->whereIn('slug', PageController::SLUGS)->get()
            ->reject(fn (Page $p) => $p->isVisibleIn($locale))->pluck('slug')->all();
        $slugs = array_values(array_diff(PageController::SLUGS, $hidden));
        request()->attributes->set($cacheKey, $slugs);

        return $slugs;
    }
}
