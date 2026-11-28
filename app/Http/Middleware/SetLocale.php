<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Routing\LocalizedRoutes;
use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ermittelt die Sprache: Adresse (/en/…) → ?lang → Konto → Sitzung → Cookie → Browser → Deutsch.
 *
 * Läuft zweimal: global (ohne Sitzung – damit auch 404-Seiten unbekannter Adressen übersetzt sind)
 * und in der web-Gruppe vor der Routen-Bindung (mit Sitzung und Konto).
 */
class SetLocale
{
    public const COOKIE = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        // Erlaubt sind die aktiven Sprachen der Website – im Admin und Trainer-Bereich alle.
        $allowed = Locale::available($request);
        $isAllowed = fn (mixed $l) => is_string($l) && in_array($l, $allowed, true);

        $fromUrl = $request->segment(1);
        $fromUrlSupported = is_string($fromUrl) && Locale::isSupported($fromUrl);
        $query = $request->query('lang');
        $chosen = match (true) {
            $isAllowed($fromUrl) => $fromUrl,
            $fromUrlSupported => Locale::DEFAULT, // Adresse in abgeschalteter Sprache → Deutsch (GET wird unten umgeleitet)
            $isAllowed($query) => $query,
            default => null,
        };
        $rawCookie = $request->cookie(self::COOKIE);
        $cookie = $isAllowed($rawCookie) ? $rawCookie : null;
        // Ein Cookie mit abgeschalteter Sprache bleibt stehen – nach dem Wiedereinschalten gilt es wieder.
        $keepCookie = is_string($rawCookie) && Locale::isSupported($rawCookie) && ! $isAllowed($rawCookie);
        $header = Locale::fromHeader($request->header('Accept-Language'), $allowed);

        if (! $request->hasSession()) {
            self::apply($chosen ?? $cookie ?? $header ?? Locale::DEFAULT);

            return $next($request);
        }

        if ($fromUrlSupported && $request->isMethod('GET')) {
            // Abgeschaltete Sprache in der Adresse → dieselbe Seite auf Deutsch.
            if (! $isAllowed($fromUrl)) {
                $request->session()->reflash(); // Meldungen und Fehler eines vorherigen Formulars nicht verlieren

                return redirect()->to(LocalizedRoutes::switchUrl(Locale::DEFAULT), 302);
            }
            // Alter Link mit ?lang auf einer Adresse mit Sprache (/de/kurse?lang=en) → dieselbe Seite in der Sprache.
            if ($isAllowed($query)) {
                $request->session()->reflash();

                return redirect()->to(LocalizedRoutes::switchUrl($query), 302);
            }
        }

        /** @var User|null $user */
        $user = $request->user();
        // Rückfall wegen abgeschalteter Sprache (POST auf /en/…) gilt nur für diese Anfrage und wird nicht gemerkt.
        $isFallback = $fromUrlSupported && ! $isAllowed($fromUrl);
        if ($chosen !== null && $isFallback) {
            $locale = $chosen;
        } elseif ($chosen !== null) {
            $locale = $chosen;
            $request->session()->put('locale', $locale);
            // Eine abgeschaltete Kontosprache bleibt gespeichert – nach dem Wiedereinschalten gilt sie wieder.
            $keepStored = Locale::isSupported($user?->locale) && ! $isAllowed($user?->locale);
            if ($user && $user->locale !== $locale && ! $keepStored) {
                $user->forceFill(['locale' => $locale])->save();
            }
        } else {
            $session = $request->session()->get('locale');
            $locale = match (true) {
                $user !== null && $isAllowed($user->locale) => (string) $user->locale,
                is_string($session) && $isAllowed($session) => $session,
                default => $cookie ?? $header ?? Locale::DEFAULT,
            };
        }
        self::apply($locale);

        $response = $next($request);
        // Cookie immer mit der aktiven Sprache abgleichen – auch Seiten ohne Sitzung (404) kennen sie dann.
        $alreadySet = array_filter($response->headers->getCookies(), fn (Cookie $c) => $c->getName() === self::COOKIE) !== [];
        if ($cookie !== $locale && ! $alreadySet && ! $keepCookie) {
            $response->headers->setCookie(self::cookie($locale));
        }

        return $response;
    }

    /** Merkt die Wahl ein Jahr lang – auch für Gäste und über das Abmelden hinaus. */
    public static function cookie(string $locale): Cookie
    {
        return Cookie::create(self::COOKIE, $locale, now()->addYear(), '/', null, null, true, false, Cookie::SAMESITE_LAX);
    }

    private static function apply(string $locale): void
    {
        app()->setLocale($locale);
        Carbon::setLocale($locale);
        Number::useLocale($locale);
    }
}
