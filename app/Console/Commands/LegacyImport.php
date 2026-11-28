<?php

namespace App\Console\Commands;

use App\Services\Legacy\LegacyImporter;
use Illuminate\Console\Command;

class LegacyImport extends Command
{
    protected $signature = 'legacy:import
        {--dry-run : Nur prüfen, nichts speichern}
        {--photos= : Pfad zum alten Bildordner admin/photos (ohne Angabe werden Bilder übersprungen)}';

    protected $description = 'Übernimmt Inhalte, Kategorien, Kurse, Termine und Nutzer aus der Altdatenbank';

    public function handle(LegacyImporter $importer): int
    {
        $photos = $this->option('photos');
        $report = $importer->run(is_string($photos) && $photos !== '' ? $photos : null, (bool) $this->option('dry-run'));

        $this->table(
            ['Abschnitt', 'importiert', 'übersprungen'],
            array_map(fn (string $s) => [$s, $report->count($s), $report->skippedCount($s)], $report->sections()),
        );

        foreach ($report->notes() as $note) {
            $this->line("  • $note");
        }

        return self::SUCCESS;
    }
}
