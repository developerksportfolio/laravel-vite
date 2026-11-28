<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Unterstützte Oberflächensprachen. Deutsch ist Standard und Rückfallsprache.
 */
final class Locale
{
    public const DEFAULT = 'de';

    public const SUPPORTED = ['de', 'en', 'sq'];

    /**
     * Führt $callback in der Sprache $locale aus und stellt danach die vorherige Sprache wieder her.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function using(?string $locale, callable $callback): mixed
    {
        $previous = app()->getLocale();
        app()->setLocale(self::isSupported($locale) ? (string) $locale : self::DEFAULT);
        try {
            return $callback();
        } finally {
            app()->setLocale($previous);
        }
    }

    public static function isSupported(?string $locale): bool
    {
        return in_array($locale, self::SUPPORTED, true);
    }

    /**
     * Erste unterstützte Sprache aus einem Accept-Language-Header (nach q-Gewichtung), sonst null.
     */
    /**
     * @param  list<string>|null  $allowed  nur diese Sprachen berücksichtigen (Standard: alle unterstützten)
     */
    public static function fromHeader(?string $header, ?array $allowed = null): ?string
    {
        if (! $header) {
            return null;
        }
        $candidates = [];
        foreach (explode(',', $header) as $i => $part) {
            $pieces = explode(';', trim($part));
            $tag = strtolower(trim($pieces[0]));
            $q = 1.0;
            foreach (array_slice($pieces, 1) as $param) {
                if (str_starts_with(trim($param), 'q=')) {
                    $q = (float) substr(trim($param), 2);
                }
            }
            $candidates[] = [substr($tag, 0, 2), $q, $i];
        }
        usort($candidates, fn (array $a, array $b) => [$b[1], $a[2]] <=> [$a[1], $b[2]]);
        foreach ($candidates as [$lang, $q]) {
            if ($q > 0 && self::isSupported($lang) && ($allowed === null || in_array($lang, $allowed, true))) {
                return $lang;
            }
        }

        return null;
    }

    /**
     * Sprachen, in denen die Website Besuchern und Kunden angeboten wird (Einstellung „Sprachen der Website“).
     *
     * @return list<string>
     */
    public static function active(): array
    {
        return app(Settings::class)->activeLocales();
    }

    public static function isActive(?string $locale): bool
    {
        return in_array($locale, self::active(), true);
    }

    /** Admin und Trainer-Bereich (/{sprache}/admin…, alt: /admin…) – dort gelten immer alle Sprachen. */
    public static function isStaffArea(?Request $request = null): bool
    {
        $request ??= request();

        return $request->segment(1) === 'admin'
            || (self::isSupported($request->segment(1)) && $request->segment(2) === 'admin');
    }

    /**
     * Sprachen, die im aktuellen Bereich gewählt werden können.
     *
     * @return list<string>
     */
    public static function available(?Request $request = null): array
    {
        return self::isStaffArea($request) ? self::SUPPORTED : self::active();
    }

    /** Sprache für Kunden-Mails: eine abgeschaltete Sprache wird zu Deutsch (gespeichert bleibt sie). */
    public static function forCustomer(?string $locale): string
    {
        return self::isActive($locale) ? (string) $locale : self::DEFAULT;
    }

    /** Name der Sprache in der Sprache selbst (wird nicht übersetzt). */
    public static function label(string $locale): string
    {
        return match ($locale) {
            'en' => 'English',
            'sq' => 'Shqip',
            default => 'Deutsch',
        };
    }
}
