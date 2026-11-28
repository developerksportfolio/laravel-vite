<?php

namespace App\Routing;

use App\Support\Locale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use LogicException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Sprach-Adressen: jede Route gibt es als /de/…, /en/…, /sq/… mit übersetzten Pfadteilen
 * (Wörterbuch lang/{locale}/routes.php). Intern heißen die Routen „{locale}.{name}“,
 * nach außen arbeitet der Code weiter mit den Namen ohne Sprachteil.
 */
final class LocalizedRoutes
{
    /** Routen, deren Parameter selbst ein übersetzter Pfadteil ist (feste Inhaltsseiten). */
    public const TRANSLATED_PARAMETERS = ['pages.show' => 'page'];

    private static ?string $registering = null;

    /** @var array<string, array<string, string>> */
    private static array $dictionaries = [];

    /** Setzt die Sprache, in der gerade Routen registriert werden (null = fertig). */
    public static function registering(?string $locale): void
    {
        self::$registering = $locale;
        if ($locale !== null) {
            Route::resourceVerbs(['create' => self::segment('neu'), 'edit' => self::segment('bearbeiten')]);
        }
    }

    public static function segment(string $german, ?string $locale = null): string
    {
        $locale ??= self::$registering ?? app()->getLocale();
        if ($locale === Locale::DEFAULT) {
            return $german;
        }

        return self::dictionary($locale)[$german]
            ?? throw new LogicException("Kein übersetzter Pfadteil für „{$german}“ in lang/{$locale}/routes.php.");
    }

    /** Übersetzt jeden Pfadteil eines deutschen Pfads; {Platzhalter} bleiben unverändert. */
    public static function path(string $germanPath, ?string $locale = null): string
    {
        $parts = array_map(
            fn (string $part) => $part === '' || str_starts_with($part, '{') ? $part : self::segment($part, $locale),
            explode('/', $germanPath),
        );

        return implode('/', $parts);
    }

    public static function germanSegment(string $translated, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        if ($locale === Locale::DEFAULT) {
            return array_key_exists($translated, self::dictionary(Locale::DEFAULT)) ? $translated : null;
        }
        $german = array_search($translated, self::dictionary($locale), true);

        return $german === false ? null : (string) $german;
    }

    public static function has(string $name): bool
    {
        return Route::has($name) || Route::has(app()->getLocale().'.'.$name);
    }

    public static function is(string ...$patterns): bool
    {
        $name = self::currentName();

        return $name !== null && Str::is($patterns, $name);
    }

    /** Name der aktuellen Route ohne Sprachteil. */
    public static function currentName(): ?string
    {
        $name = request()->route()?->getName();

        return $name === null ? null : self::stripLocale($name);
    }

    public static function stripLocale(string $name): string
    {
        $prefix = Str::before($name, '.');

        return Locale::isSupported($prefix) ? Str::after($name, '.') : $name;
    }

    /**
     * @param  array<array-key, mixed>|string|int  $parameters
     */
    public static function urlFor(string $locale, string $name, array|string|int $parameters = [], bool $absolute = true): string
    {
        return Locale::using($locale, fn () => route($name, $parameters, $absolute));
    }

    /**
     * Wandelt einen alten Pfad ohne Sprache (= deutscher Pfad) in den Pfad der Sprache um.
     * Läuft über Route-Matching, damit Inhalts-Slugs wie „neu“ nicht übersetzt werden.
     */
    public static function localizePath(string $legacyPath, string $locale, string $method = 'GET'): ?string
    {
        try {
            $route = app('router')->getRoutes()->match(Request::create('/'.Locale::DEFAULT.'/'.ltrim($legacyPath, '/'), $method));
        } catch (HttpException) {
            return null;
        }
        $name = $route->getName();
        if ($name === null || ! str_starts_with($name, Locale::DEFAULT.'.')) {
            return null;
        }

        return self::urlFor($locale, self::stripLocale($name), self::pathParameters($route), false);
    }

    /**
     * Die angezeigte Seite gibt es nur in diesen Sprachen (Inhalt in anderen Sprachen ausgeblendet).
     *
     * @param  list<string>  $locales
     */
    public static function restrictTo(array $locales): void
    {
        request()->attributes->set('content_locales', $locales);
    }

    public static function isAvailableIn(string $locale): bool
    {
        $locales = request()->attributes->get('content_locales');

        return ! is_array($locales) || in_array($locale, $locales, true);
    }

    /** Dieselbe Seite in einer anderen Sprache (für Umschalter und hreflang) – ist sie dort ausgeblendet, die Startseite. */
    public static function switchUrl(string $locale): string
    {
        if (! self::isAvailableIn($locale)) {
            return self::urlFor($locale, 'home');
        }
        $route = request()->route();
        $name = self::currentName();
        if ($route === null || $name === null || ! Locale::isSupported(Str::before((string) $route->getName(), '.'))) {
            return self::urlFor($locale, 'home');
        }
        $parameters = self::pathParameters($route);
        $key = self::TRANSLATED_PARAMETERS[$name] ?? null;
        if ($key !== null && is_string($parameters[$key] ?? null)) {
            $parameters[$key] = self::germanSegment($parameters[$key]) ?? $parameters[$key];
        }
        $url = self::urlFor($locale, $name, $parameters);
        $query = array_diff_key(request()->query(), ['lang' => true]);

        return $query === [] ? $url : $url.'?'.http_build_query($query);
    }

    /**
     * Übersetzt Parameter, die selbst Pfadteile sind (z. B. „ueber-uns“ → „about-us“).
     */
    public static function translateParameters(string $name, mixed $parameters, string $locale): mixed
    {
        $key = self::TRANSLATED_PARAMETERS[$name] ?? null;
        if ($key === null) {
            return $parameters;
        }
        $translate = fn (string $value): string => $locale === Locale::DEFAULT ? $value : (self::dictionary($locale)[$value] ?? $value);
        if (is_string($parameters)) {
            return $translate($parameters);
        }
        if (is_array($parameters)) {
            foreach ([$key, 0] as $k) {
                if (isset($parameters[$k]) && is_string($parameters[$k])) {
                    $parameters[$k] = $translate($parameters[$k]);
                    break;
                }
            }
        }

        return $parameters;
    }

    /**
     * Nur echte Pfad-Parameter – Routen-Standardwerte wie „type“ bei News/Events/Jobs würden sonst als ?type=… angehängt.
     *
     * @return array<string, mixed>
     */
    private static function pathParameters(\Illuminate\Routing\Route $route): array
    {
        return array_intersect_key($route->originalParameters(), array_flip($route->parameterNames()));
    }

    /** @return array<string, string> */
    private static function dictionary(string $locale): array
    {
        if (! isset(self::$dictionaries[$locale])) {
            $lines = Lang::get('routes', [], $locale);
            self::$dictionaries[$locale] = is_array($lines) ? $lines : [];
        }

        return self::$dictionaries[$locale];
    }
}
