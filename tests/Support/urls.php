<?php

use App\Routing\LocalizedRoutes;

/**
 * Alter (deutscher) Pfad ohne Sprache → Pfad in der Sprache, z. B. pfad('en', '/admin/kurse') = '/en/admin/courses'.
 */
function pfad(string $locale, string $legacyPath): string
{
    [$path, $query] = array_pad(explode('?', $legacyPath, 2), 2, null);
    // Auch schon deutsche Pfade mit /de annehmen (z. B. aus route(..., false)).
    $path = preg_replace('~^/de(?=/|$)~', '', (string) $path) ?: '/';
    $localized = null;
    foreach (['GET', 'POST', 'PUT', 'DELETE'] as $method) {
        $localized ??= $path === '/' ? LocalizedRoutes::urlFor($locale, 'home', absolute: false) : LocalizedRoutes::localizePath($path, $locale, $method);
    }
    if ($localized === null) {
        throw new RuntimeException("Keine Route für {$legacyPath}");
    }

    return $localized.($query !== null ? '?'.$query : '');
}
