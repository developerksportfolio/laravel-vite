<?php

use Illuminate\Support\Arr;

/**
 * Deutsche Oberflächentexte (aus lang/de), die in der Zielsprache anders lauten – dürfen dort nicht erscheinen.
 *
 * @return list<string>
 */
function deutscheReste(string $locale, array $files = ['admin', 'common', 'enums', 'trainer', 'export']): array
{
    $texte = [];
    foreach ($files as $file) {
        if (! is_file(lang_path("de/$file.php"))) {
            continue;
        }
        $de = Arr::dot(require lang_path("de/$file.php"));
        $other = Arr::dot(require lang_path("$locale/$file.php"));
        foreach ($de as $key => $text) {
            // Nur eindeutige, längere Texte ohne Platzhalter – kurze Wörter kommen auch in Testdaten vor.
            if (is_string($text) && mb_strlen($text) >= 8 && ! str_contains($text, ':') && ($other[$key] ?? null) !== $text) {
                $texte[] = $text;
            }
        }
    }

    return array_values(array_unique($texte));
}

/** Seiteninhalt ohne Attributwerte – Werte wie value="abgemeldet" sind Daten, keine Oberfläche. */
function sichtbarerText(string $html): string
{
    return (string) preg_replace('/="[^"]*"/', '=""', $html);
}
