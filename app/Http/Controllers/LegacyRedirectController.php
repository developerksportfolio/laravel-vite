<?php

namespace App\Http\Controllers;

use App\Routing\LocalizedRoutes;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Adressen ohne Sprache (/kurse, /admin/buchungen?status=…) → 302 auf /{sprache}/{übersetzter Pfad}.
 * 302 statt 301: das Ziel hängt von der Person ab (Konto, Sitzung, Cookie, Browser).
 */
class LegacyRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless($request->isMethod('GET') || $request->isMethod('HEAD'), 404);
        abort_if(Locale::isSupported($request->segment(1)), 404);

        $locale = app()->getLocale();
        $target = $request->path() === '/'
            ? LocalizedRoutes::urlFor($locale, 'home', absolute: false)
            : LocalizedRoutes::localizePath('/'.$request->path(), $locale);
        abort_if($target === null, 404);

        $query = array_diff_key($request->query(), ['lang' => true]);

        return redirect()->to($target.($query === [] ? '' : '?'.http_build_query($query)), 302);
    }
}
