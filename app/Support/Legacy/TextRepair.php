<?php

namespace App\Support\Legacy;

/**
 * Repariert Texte aus der Altdatenbank: doppelt kodierte Umlaute ("AnfÃ¤nger"),
 * HTML-Entities und leere Platzhalter wie "<br>".
 */
final class TextRepair
{
    /**
     * Typisches Mojibake: "Ã"/"Â" gefolgt von einem Zeichen, das entsteht, wenn UTF-8-Bytes
     * als Windows-1252 gelesen und erneut als UTF-8 gespeichert wurden.
     */
    private const MOJIBAKE = '/(?:[ÃÂ][\x{0080}-\x{00BF}\x{0152}\x{0153}\x{0160}\x{0161}\x{0178}\x{017D}\x{017E}\x{0192}\x{02C6}\x{02DC}\x{2013}-\x{203A}\x{20AC}\x{2122}])+/u';

    /**
     * Repariert nur die betroffenen Abschnitte – korrekte Umlaute, Emojis oder Pfeile bleiben unberührt.
     */
    public static function fix(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return (string) preg_replace_callback(self::MOJIBAKE, function (array $m): string {
            $candidate = mb_convert_encoding($m[0], 'Windows-1252', 'UTF-8');

            return mb_check_encoding($candidate, 'UTF-8') ? $candidate : $m[0];
        }, $value);
    }

    public static function plain(?string $value): ?string
    {
        $text = html_entity_decode((string) self::fix($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));

        return $text === '' ? null : $text;
    }

    public static function html(?string $value): ?string
    {
        $html = self::fix($value);

        return self::plain($html) === null ? null : trim((string) $html);
    }
}
