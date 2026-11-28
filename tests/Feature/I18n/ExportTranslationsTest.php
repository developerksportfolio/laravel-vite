<?php

use App\Console\Commands\ExportTranslations;
use Illuminate\Support\Arr;

it('schreibt eine Liste aller Texte einer Sprache zum Gegenlesen', function () {
    $dir = sys_get_temp_dir().'/lang-review-'.uniqid();

    $this->artisan('lang:review', ['locale' => 'sq', '--path' => $dir])->assertSuccessful();

    $md = (string) file_get_contents("$dir/sq.md");
    $erwartet = 0;
    foreach (ExportTranslations::FILES as $file) {
        if (is_file(lang_path("de/$file.php"))) {
            $erwartet += count(Arr::dot(require lang_path("de/$file.php")));
        }
    }
    $zeilen = array_filter(explode("\n", $md), fn ($z) => str_starts_with($z, '| `'));

    expect(count($zeilen))->toBe($erwartet)
        ->and($md)->toContain('| `public` | `home.popular` | Beliebte Kurse | Kurset më të kërkuara |')
        ->and($md)->toContain('Deutsch');
});

it('lehnt unbekannte Sprachen ab', function () {
    $this->artisan('lang:review', ['locale' => 'fr'])->assertFailed();
});
