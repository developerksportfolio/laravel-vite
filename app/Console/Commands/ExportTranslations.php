<?php

namespace App\Console\Commands;

use App\Support\Locale;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;

/**
 * Schreibt alle eigenen Oberflächentexte einer Sprache neben das Deutsche – als Liste zum Gegenlesen.
 */
class ExportTranslations extends Command
{
    /** Eigene Übersetzungsdateien (die Framework-Dateien von laravel-lang sind bereits geprüft). */
    public const FILES = ['formats', 'common', 'enums', 'public', 'auth_pages', 'account', 'booking', 'vouchers', 'newsletter',
        'trainer', 'admin', 'mail', 'pdf', 'messages', 'export', 'routes'];

    protected $signature = 'lang:review {locale : en oder sq} {--path= : Zielordner (Standard: docs/uebersetzungen im Projekt)}';

    protected $description = 'Schreibt eine Tabelle Datei · Schlüssel · Deutsch · Übersetzung zum Gegenlesen.';

    public function handle(): int
    {
        $locale = (string) $this->argument('locale');
        if ($locale === Locale::DEFAULT || ! Locale::isSupported($locale)) {
            $this->error('Bitte en oder sq angeben.');

            return self::FAILURE;
        }

        $label = Locale::label($locale);
        $lines = [
            "# Übersetzungen zum Gegenlesen: {$label}",
            '',
            'Erzeugt mit `php artisan lang:review '.$locale.'`. Änderungen bitte in `web/lang/'.$locale.'/<Datei>.php` eintragen.',
            'Platzhalter wie `:name` und Formatcodes (z. B. `D. MMMM YYYY`) bleiben unverändert.',
            '',
            "| Datei | Schlüssel | Deutsch | {$label} |",
            '|---|---|---|---|',
        ];

        foreach (self::FILES as $file) {
            $dePath = lang_path("de/{$file}.php");
            if (! is_file($dePath)) {
                continue;
            }
            $de = Arr::dot(require $dePath);
            $otherPath = lang_path("{$locale}/{$file}.php");
            $other = is_file($otherPath) ? Arr::dot(require $otherPath) : [];
            foreach ($de as $key => $text) {
                $lines[] = "| `{$file}` | `{$key}` | ".$this->cell($text).' | '.$this->cell($other[$key] ?? '').' |';
            }
        }

        $dir = (string) ($this->option('path') ?: base_path('../docs/uebersetzungen'));
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents("{$dir}/{$locale}.md", implode("\n", $lines)."\n");
        $this->info("Geschrieben: {$dir}/{$locale}.md");

        return self::SUCCESS;
    }

    private function cell(mixed $text): string
    {
        return str_replace(['|', "\n"], ['\|', ' '], (string) $text);
    }
}
