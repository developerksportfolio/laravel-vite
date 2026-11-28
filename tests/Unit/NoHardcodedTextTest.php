<?php

/**
 * Wächter: Keine fest eingebauten (deutschen) Texte in Views und Meldungen – alles läuft über __().
 * Noch nicht umgestellte Dateien stehen in tests/Fixtures/hardcoded-text-allowlist.php (wird leer).
 */
const HT_ALLOWED_TOKENS = ['PDF', 'CSV', 'Excel', 'IBAN', 'BIC', 'OK', '©', 'DE', 'EN', 'SQ', 'X', 'Kursplatz', 'Quill', 'Mailpit', 'XXXX-XXXX'];

function htRoot(): string
{
    return dirname(__DIR__, 2);
}

function htHasWords(string $text): bool
{
    $text = html_entity_decode(trim($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    if ($text === '' || in_array($text, HT_ALLOWED_TOKENS, true)) {
        return false;
    }

    return (bool) preg_match('/\p{L}{2,}/u', $text);
}

/** @return list<string> Fundstellen in einer Blade-Datei */
function htBladeFindings(string $content): array
{
    $c = preg_replace('/\{\{--.*?--\}\}/s', '', $content) ?? '';
    $c = preg_replace('/<script\b.*?<\/script>/si', '', $c) ?? '';
    $c = preg_replace('/<style\b.*?<\/style>/si', '', $c) ?? '';
    $c = preg_replace('/<!--.*?-->/s', '', $c) ?? '';
    $c = preg_replace('/@php\b.*?@endphp/s', '', $c) ?? '';
    $c = preg_replace('/\{!!.*?!!\}/s', '', $c) ?? '';
    $c = preg_replace('/\{\{.*?\}\}/s', '', $c) ?? '';
    // Direktiven samt (verschachtelter) Klammern entfernen
    $c = preg_replace('/@[a-zA-Z]+\s*(\((?:[^()]|(?1))*\))?/', '', $c) ?? '';

    $found = [];
    if (preg_match_all('/(?<![:\w-])(placeholder|aria-label|title|alt|data-confirm|label)="([^"]*)"/', $c, $m)) {
        foreach ($m[2] as $i => $value) {
            if (htHasWords($value)) {
                $found[] = $m[1][$i].'="'.$value.'"';
            }
        }
    }
    // Gebundene Attribute (:title="$x->y") sind PHP-Ausdrücke, kein Text – ihr "->" würde sonst Tags zerschneiden.
    $c = preg_replace('/(?<=\s):[\w.-]+="[^"]*"/', '', $c) ?? '';
    $c = preg_replace('/<[^>]*>/s', '<>', $c) ?? '';
    foreach (explode('<>', $c) as $text) {
        if (htHasWords($text)) {
            $found[] = trim(mb_substr(preg_replace('/\s+/u', ' ', $text) ?? '', 0, 60));
        }
    }

    return $found;
}

/** @return list<string> Fundstellen in einer PHP-Datei unter app/ */
function htPhpFindings(string $content): array
{
    $lit = '(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")';
    $patterns = [
        "/->with\\('status',\\s*$lit/",
        "/\\\$fail\\($lit/",
        "/->(?:subject|line|greeting|action)\\($lit/",
        "/abort(?:_if|_unless)?\\([^;]*?,\\s*$lit\\s*\\)/",
        "/withErrors\\(\\[[^\\]]*?=>\\s*$lit/s",
        "/withMessages\\(\\[[^\\]]*?=>\\s*\\[?\\s*$lit/s",
        "/\\\$this->(?:info|error|line|warn)\\($lit/",
    ];
    $found = [];
    foreach ($patterns as $p) {
        if (preg_match_all($p, $content, $m)) {
            foreach ($m[1] as $s) {
                if (htHasWords(stripslashes(substr($s, 1, -1)))) {
                    $found[] = mb_substr($s, 0, 60);
                }
            }
        }
    }
    // Literale in label()/attributes()/messages()/headings()
    if (preg_match_all('/function (?:label|attributes|messages|headings)\(\)[^{]*\{(.*?)\n    \}/s', $content, $bodies)) {
        foreach ($bodies[1] as $body) {
            if (preg_match_all("/(?:=>|\\[|,)\\s*$lit/", $body, $m)) {
                foreach ($m[1] as $s) {
                    $value = stripslashes(substr($s, 1, -1));
                    // Schlüssel wie 'first_name' oder Routennamen sind keine Texte
                    if (htHasWords($value) && ! preg_match('/^[a-z0-9_.]+$/', $value)) {
                        $found[] = mb_substr($s, 0, 60);
                    }
                }
            }
        }
    }

    return $found;
}

/** @return array<string, list<string>> */
function htScan(): array
{
    $root = htRoot();
    $result = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/resources/views", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (str_ends_with($f->getFilename(), '.blade.php') && ! str_contains($f->getPathname(), '/vendor/')) {
            $hits = htBladeFindings((string) file_get_contents($f->getPathname()));
            if ($hits) {
                $result[substr($f->getPathname(), strlen($root) + 1)] = $hits;
            }
        }
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/app", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $path = $f->getPathname();
        // Betreiber-Werkzeuge (Artisan, Altdaten-Import) bleiben deutsch.
        if (! str_ends_with($path, '.php') || str_contains($path, '/app/Console/') || str_contains($path, '/app/Services/Legacy/')) {
            continue;
        }
        $hits = htPhpFindings((string) file_get_contents($path));
        if ($hits) {
            $result[substr($path, strlen($root) + 1)] = $hits;
        }
    }
    ksort($result);

    return $result;
}

it('hat keine fest eingebauten Texte außerhalb der Ausnahmeliste', function () {
    $allow = require htRoot().'/tests/Fixtures/hardcoded-text-allowlist.php';
    $offen = array_diff_key(htScan(), array_flip($allow));

    expect($offen)->toBe([], "Feste Texte gefunden – bitte über __() übersetzen:\n".print_r($offen, true));
});

it('führt keine Dateien ohne Funde mehr in der Ausnahmeliste', function () {
    $allow = require htRoot().'/tests/Fixtures/hardcoded-text-allowlist.php';
    $unnoetig = array_values(array_diff($allow, array_keys(htScan())));

    expect($unnoetig)->toBe([], 'Diese Dateien sind schon sauber – aus der Ausnahmeliste entfernen.');
});
