<?php

namespace App\Services\Legacy;

/**
 * Sammelt Zähler und Hinweise eines Importlaufs.
 */
final class ImportReport
{
    /** @var array<string, int> */
    private array $imported = [];

    /** @var array<string, int> */
    private array $skipped = [];

    /** @var list<string> */
    private array $notes = [];

    public function imported(string $section, int $n = 1): void
    {
        $this->imported[$section] = ($this->imported[$section] ?? 0) + $n;
    }

    public function skipped(string $section, string $reason): void
    {
        $this->skipped[$section] = ($this->skipped[$section] ?? 0) + 1;
        $this->note("$section: übersprungen – $reason");
    }

    public function note(string $note): void
    {
        $this->notes[] = $note;
    }

    public function count(string $section): int
    {
        return $this->imported[$section] ?? 0;
    }

    public function skippedCount(string $section): int
    {
        return $this->skipped[$section] ?? 0;
    }

    /**
     * @return list<string>
     */
    public function sections(): array
    {
        return array_values(array_unique([...array_keys($this->imported), ...array_keys($this->skipped)]));
    }

    /**
     * @return list<string>
     */
    public function notes(): array
    {
        return $this->notes;
    }
}
