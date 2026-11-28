<?php

namespace App\Support;

use Mews\Purifier\Facades\Purifier;

/**
 * Bereinigt HTML gegen XSS (HTML Purifier, Profil "default").
 */
final class Html
{
    public static function clean(mixed $value): ?string
    {
        if ($value === null || ! is_scalar($value)) {
            return null;
        }

        // Der Editor (Quill) schreibt jedes Leerzeichen als &nbsp; – sonst bricht Text nie um.
        $clean = trim(str_replace("\u{00A0}", ' ', (string) Purifier::clean((string) $value)));

        return trim(strip_tags($clean, '<img>')) === '' ? null : $clean;
    }
}
