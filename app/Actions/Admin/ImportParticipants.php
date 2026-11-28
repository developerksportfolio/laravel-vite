<?php

namespace App\Actions\Admin;

use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CSV-Import von Teilnehmern in einen Termin. Prüft erst alle Zeilen, speichert dann alles oder nichts.
 * Excel-kompatibel: BOM, Windows-1252, „;“ oder „,“, Datum TT.MM.JJJJ oder JJJJ-MM-TT.
 */
final class ImportParticipants
{
    public const MAX_ROWS = 500;

    /**
     * Erkannte Spaltennamen je Spalte (DE/EN/SQ), normalisiert wie die Kopfzeile: klein, ohne Leerzeichen, „-“ und „_“.
     * Die Schlüssel sind zugleich die Übersetzungsschlüssel unter admin.import.columns.
     */
    public const ALIASES = [
        'vorname' => ['vorname', 'firstname', 'emri'],
        'nachname' => ['nachname', 'lastname', 'mbiemri'],
        'email' => ['email'],
        'geburtsdatum' => ['geburtsdatum', 'dateofbirth', 'birthdate', 'datelindja', 'datëlindja'],
        'telefon' => ['telefon', 'phone', 'telefoni'],
    ];

    private const REQUIRED = ['vorname', 'nachname', 'email'];

    public function __construct(
        private readonly AdminBookCourseDate $book,
        private readonly CreateCustomer $createCustomer,
    ) {}

    /**
     * @throws ValidationException Fehler am Feld „file“, je Zeile mit Nummer
     */
    public function handle(CourseDate $date, string $path): ImportReport
    {
        $rows = $this->validRows($this->read($path));

        return DB::transaction(function () use ($date, $rows) {
            $report = new ImportReport;
            $users = [];
            $participants = collect();

            foreach ($rows as $row) {
                $user = $users[$row['email']] ??= User::where('email', $row['email'])->first();
                if (! $user) {
                    $user = $users[$row['email']] = $this->createCustomer->handle([
                        'name' => $row['vorname'].' '.$row['nachname'],
                        'email' => $row['email'],
                        'phone' => $row['telefon'],
                    ]);
                    // Der neue Kontoinhaber ist die importierte Person selbst.
                    $user->accountHolder()->update(['first_name' => $row['vorname'], 'last_name' => $row['nachname'], 'birth_date' => $row['geburtsdatum']]);
                    $report->newAccounts++;
                }

                $participant = $this->findParticipant($user, $row)
                    ?? $user->participants()->create(['first_name' => $row['vorname'], 'last_name' => $row['nachname'], 'birth_date' => $row['geburtsdatum']]);

                if (! $participants->contains('id', $participant->id)) {
                    $participants->push($participant);
                }
            }

            $result = $this->book->handle($date, $participants);
            $report->confirmed = count($result->confirmed);
            $report->waitlisted = count($result->waitlisted);
            $report->alreadyBooked = count($result->alreadyBooked);

            return $report;
        });
    }

    /**
     * @return list<array<int, string>> Zeilen inkl. Kopfzeile, UTF-8
     */
    private function read(string $path): array
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $delimiter = str_contains($lines[0] ?? '', ';') ? ';' : ',';

        $rows = [];
        $handle = fopen('php://memory', 'r+');
        if ($handle === false) {
            return [];
        }
        fwrite($handle, $content);
        rewind($handle);
        while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $rows[] = array_map(fn ($v) => trim((string) $v), $row);
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @param  list<array<int, string>>  $rows
     * @return list<array{vorname: string, nachname: string, email: string, geburtsdatum: ?string, telefon: ?string}>
     */
    private function validRows(array $rows): array
    {
        $header = array_map(fn (string $h) => str_replace(['-', ' ', '_'], '', mb_strtolower($h)), $rows[0] ?? []);
        $index = [];
        foreach (self::ALIASES as $key => $aliases) {
            foreach ($header as $pos => $name) {
                if (in_array($name, $aliases, true)) {
                    $index[$key] = $pos;
                    break;
                }
            }
        }

        $missing = array_diff(self::REQUIRED, array_keys($index));
        if ($missing !== []) {
            throw ValidationException::withMessages(['file' => array_values(array_map(
                fn ($k) => (string) __('admin.import.errors.column_missing', ['column' => self::label($k)]),
                $missing,
            ))]);
        }

        $data = [];
        $errors = [];
        foreach (array_slice($rows, 1, null, true) as $i => $row) {
            if (implode('', $row) === '') {
                continue;
            }
            $line = $i + 1;
            $get = fn (string $key) => isset($index[$key]) ? ($row[$index[$key]] ?? '') : '';

            $entry = [
                'vorname' => $get('vorname'),
                'nachname' => $get('nachname'),
                'email' => mb_strtolower($get('email')),
                'geburtsdatum' => null,
                'telefon' => $get('telefon') !== '' ? mb_substr($get('telefon'), 0, 40) : null,
            ];

            foreach (['vorname', 'nachname'] as $key) {
                if ($entry[$key] === '') {
                    $errors[] = (string) __('admin.import.errors.missing', ['line' => $line, 'field' => self::label($key)]);
                } elseif (mb_strlen($entry[$key]) > 255) {
                    $errors[] = (string) __('admin.import.errors.too_long', ['line' => $line, 'field' => self::label($key)]);
                }
            }
            if (filter_var($entry['email'], FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = (string) __('admin.import.errors.invalid_email', ['line' => $line]);
            }
            if ($get('geburtsdatum') !== '') {
                $birth = self::parseDate($get('geburtsdatum'));
                if ($birth === null) {
                    $errors[] = (string) __('admin.import.errors.invalid_birth_date', ['line' => $line]);
                } elseif ($birth->isFuture()) {
                    $errors[] = (string) __('admin.import.errors.future_birth_date', ['line' => $line]);
                } else {
                    $entry['geburtsdatum'] = $birth->toDateString();
                }
            }

            $data[] = $entry;
        }

        if (count($data) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => (string) __('admin.import.errors.max_rows', ['max' => self::MAX_ROWS])]);
        }
        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => array_slice($errors, 0, 20)]);
        }
        if ($data === []) {
            throw ValidationException::withMessages(['file' => (string) __('admin.import.errors.empty')]);
        }

        return $data;
    }

    /** Spaltenname in der aktuellen Sprache (Fehlermeldungen, Vorlage). */
    public static function label(string $column): string
    {
        return (string) __('admin.import.columns.'.$column);
    }

    /**
     * Inhalt der Import-Vorlage in der aktuellen Sprache: Kopfzeile und eine Beispielzeile.
     */
    public static function template(): string
    {
        $header = implode(';', array_map(self::label(...), array_keys(self::ALIASES)));

        return "\u{FEFF}".$header."\r\nMax;Muster;max.muster@example.at;".(string) __('admin.import.example_date').";0660 1234567\r\n";
    }

    private static function parseDate(string $value): ?Carbon
    {
        if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $value, $m)) {
            [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        return checkdate($mo, $d, $y) ? Carbon::create($y, $mo, $d)?->startOfDay() : null;
    }

    /**
     * @param  array{vorname: string, nachname: string, geburtsdatum: ?string}  $row
     */
    private function findParticipant(User $user, array $row): ?Participant
    {
        $sameName = $user->participants()->get()->filter(fn (Participant $p) => mb_strtolower($p->first_name) === mb_strtolower($row['vorname'])
            && mb_strtolower($p->last_name) === mb_strtolower($row['nachname']));

        // Ohne Geburtsdatum in der Datei zählt der Name; mit Datum muss es passen (oder beim Teilnehmer fehlen).
        return $sameName->first(fn (Participant $p) => $p->birth_date?->toDateString() === $row['geburtsdatum'])
            ?? $sameName->first(fn (Participant $p) => $row['geburtsdatum'] === null || $p->birth_date === null);
    }
}
