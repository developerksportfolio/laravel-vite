<?php

namespace App\Exports;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Buchungen als CSV (Excel-kompatibel: BOM, Semikolon) oder XLSX – mit Schutz vor Formel-Injection.
 */
final class BookingExport
{
    /** Spalten in Reihenfolge – Schlüssel unter export.bookings.headings. */
    private const COLUMNS = ['booking_no', 'course', 'date', 'time', 'location', 'participant', 'birth_date', 'age', 'account', 'email', 'phone',
        'status', 'waitlist_position', 'price', 'open', 'booked_on', 'source'];

    /**
     * @param  Builder<Booking>  $query
     */
    public function __construct(private readonly Builder $query) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(fn (string $key) => (string) __('export.bookings.headings.'.$key), self::COLUMNS);
    }

    /**
     * @return iterable<list<string|int|null>>
     */
    public function rows(): iterable
    {
        $bookings = (clone $this->query)
            ->with(['participant.user', 'courseDate.course', 'courseDate.location', 'payments'])
            ->lazy(500);

        foreach ($bookings as $booking) {
            $date = $booking->courseDate;
            $participant = $booking->participant;
            $time = $date->time_from ? substr($date->time_from, 0, 5).($date->time_to ? '–'.substr($date->time_to, 0, 5) : '') : null;

            yield [
                $booking->id,
                $date->course->title,
                $date->starts_on->isoFormat((string) __('formats.date_numeric')),
                $time,
                $date->location?->name,
                $participant->full_name,
                $participant->birth_date?->isoFormat((string) __('formats.date_numeric')),
                $participant->age,
                $participant->user->name,
                $participant->user->email,
                $participant->user->phone,
                $booking->status->label(),
                $booking->status === BookingStatus::Waitlist ? $booking->waitlist_position : null,
                self::amount($booking->price_cents),
                self::amount($booking->openCents()),
                $booking->created_at?->isoFormat((string) __('formats.date_numeric')),
                (string) __($booking->source === BookingSource::Admin ? 'export.bookings.source_admin' : 'export.bookings.source_online'),
            ];
        }
    }

    public function toCsvResponse(string $filename): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\u{FEFF}");
            fputcsv($out, $this->headings(), ';', '"', '');
            foreach ($this->rows() as $row) {
                fputcsv($out, array_map(fn ($v) => is_string($v) ? self::safe($v) : $v, $row), ';', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function toXlsxResponse(string $filename): StreamedResponse
    {
        return response()->streamDownload(function () {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle((string) __('export.bookings.sheet'));
            $sheet->fromArray($this->headings());
            $sheet->getStyle('1:1')->getFont()->setBold(true);

            $r = 2;
            foreach ($this->rows() as $row) {
                foreach ($row as $c => $value) {
                    $cell = [$c + 1, $r];
                    if (is_int($value)) {
                        $sheet->setCellValue($cell, $value);
                    } elseif ($value !== null) {
                        // Explizit als Text: keine Formeln, Telefonnummern und führende Nullen bleiben erhalten.
                        $sheet->setCellValueExplicit($cell, self::safe($value), DataType::TYPE_STRING);
                    }
                }
                $r++;
            }

            foreach (range(1, count($this->headings())) as $c) {
                $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
            }

            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Verhindert, dass Tabellenprogramme Zellinhalte als Formel ausführen.
     */
    public static function safe(?string $value): ?string
    {
        // Telefonnummern wie „+49 170 1234567“ enthalten keine Formel und bleiben unverändert.
        if ($value !== null && preg_match('/^\+[\d\s\/()-]+$/', $value)) {
            return $value;
        }
        if ($value !== null && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    private static function amount(?int $cents): ?string
    {
        return Money::plain($cents);
    }
}
