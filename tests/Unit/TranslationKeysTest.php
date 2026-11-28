<?php

/**
 * Alle eigenen Übersetzungsdateien haben in de, en und sq dieselben Schlüssel, Platzhalter und Mehrzahl-Varianten.
 */
/** Schlüssel, die in einer Sprache bewusst leer sein dürfen (z. B. kein „Uhr“ im Englischen). */
const MAY_BE_EMPTY = ['formats.time_suffix'];

const OWN_LANG_FILES = ['formats', 'common', 'enums', 'public', 'auth_pages', 'account', 'booking', 'vouchers', 'newsletter', 'trainer', 'admin', 'mail', 'pdf', 'messages', 'export'];

function flattenLang(array $a, string $prefix = ''): array
{
    $out = [];
    foreach ($a as $k => $v) {
        $key = $prefix === '' ? (string) $k : "$prefix.$k";
        if (is_array($v)) {
            $out += flattenLang($v, $key);
        } else {
            $out[$key] = (string) $v;
        }
    }

    return $out;
}

function placeholders(string $text): array
{
    preg_match_all('/:([a-z_]+)/i', $text, $m);
    $p = array_unique($m[1]);
    sort($p);

    return $p;
}

it('hat in allen Sprachen dieselben Schlüssel, Platzhalter und Mehrzahlformen', function (string $file) {
    $path = fn (string $l) => dirname(__DIR__, 2)."/lang/$l/$file.php";
    if (! is_file($path('de'))) {
        expect(is_file($path('en')) || is_file($path('sq')))->toBeFalse();

        return;
    }
    $de = flattenLang(require $path('de'));
    foreach (['en', 'sq'] as $l) {
        expect(is_file($path($l)))->toBeTrue("lang/$l/$file.php fehlt");
        $other = flattenLang(require $path($l));
        expect(array_keys($other))->toEqualCanonicalizing(array_keys($de));
        foreach ($de as $key => $text) {
            expect(placeholders($other[$key]))->toBe(placeholders($text), "$l/$file.$key: Platzhalter");
            expect(substr_count($other[$key], '|'))->toBe(substr_count($text, '|'), "$l/$file.$key: Mehrzahl");
            expect(trim($other[$key]) !== '' || trim($text) === '' || in_array("$file.$key", MAY_BE_EMPTY, true))->toBeTrue("$l/$file.$key ist leer");
        }
    }
})->with(OWN_LANG_FILES);

it('behält in den JSON-Übersetzungen alle Platzhalter des Originals', function (string $locale) {
    $fehler = [];
    foreach (json_decode((string) file_get_contents(lang_path("$locale.json")), true) as $original => $text) {
        // :Attribute (groß) ist die gleiche Variable wie :attribute.
        preg_match_all('/:[a-zA-Z_]+/', strtolower($original), $a);
        preg_match_all('/:[a-zA-Z_]+/', strtolower((string) $text), $b);
        $soll = array_unique($a[0]);
        sort($soll);
        $ist = array_unique($b[0]);
        sort($ist);
        if ($soll !== $ist) {
            $fehler[] = $original;
        }
    }

    expect($fehler)->toBe([]);
})->with(['de', 'en', 'sq']);
