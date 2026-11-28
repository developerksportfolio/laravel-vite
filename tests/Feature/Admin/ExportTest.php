<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(fn () => $this->actingAs(User::factory()->mitarbeiter()->create()));

it('exportiert gefilterte Buchungen als CSV mit BOM, Semikolon und Umlauten', function () {
    $b = Booking::factory()->create(['price_cents' => 8900]);
    $b->participant->update(['first_name' => 'Jürgen', 'last_name' => 'Öz']);
    Booking::factory()->waitlist()->create();

    $response = $this->get('/de/admin/buchungen/export.csv?status=confirmed')->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertDownload('Buchungen-'.today()->format('Y-m-d').'.csv');
    $csv = $response->streamedContent();

    expect($csv)->toStartWith("\u{FEFF}Buchungs-Nr.;Kurs;Termin;")
        ->toContain('Jürgen Öz')->toContain('89,00')
        ->and(substr_count(trim($csv), "\n"))->toBe(1);
});

it('entschärft Formeln in CSV und Excel', function () {
    $b = Booking::factory()->create();
    $b->participant->update(['first_name' => '=HYPERLINK("http://x")', 'last_name' => 'X']);
    $b->participant->user->update(['name' => '+1+SUM(A1)']);
    $b->participant->user->update(['phone' => '+43 660 123']);

    $csv = $this->get('/de/admin/buchungen/export.csv')->streamedContent();
    expect($csv)->toContain("'=HYPERLINK")->toContain('"+43 660 123"')->not->toContain("'+43");

    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($path, $this->get('/de/admin/buchungen/export.xlsx')->assertOk()->streamedContent());
    $sheet = IOFactory::load($path)->getActiveSheet();

    expect($sheet->getCell('A1')->getValue())->toBe('Buchungs-Nr.')
        ->and($sheet->getCell('F2')->getValue())->toStartWith("'=HYPERLINK")
        ->and($sheet->getCell('I2')->getValue())->toBe("'+1+SUM(A1)");
});

it('liefert die Teilnehmerliste als PDF und Druckansicht ohne Stornierte', function () {
    $date = CourseDate::factory()->create();
    $da = Booking::factory()->for($date)->create();
    $da->participant->update(['first_name' => 'Dora', 'last_name' => 'Dabei']);
    $weg = Booking::factory()->for($date)->create(['status' => BookingStatus::Cancelled]);
    $weg->participant->update(['first_name' => 'Wim', 'last_name' => 'Weg']);

    $this->get(route('admin.courses.dates.participants.pdf', [$date->course, $date]))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('admin.courses.dates.participants.print', [$date->course, $date]))
        ->assertOk()->assertSee('Dora Dabei')->assertDontSee('Wim Weg');
});

it('lässt internationale Telefonnummern lesbar', function () {
    $b = Booking::factory()->create();
    $b->participant->user->update(['phone' => '+49 170 1234567']);

    expect($this->get('/de/admin/buchungen/export.csv')->streamedContent())->toContain(';"+49 170 1234567";')->not->toContain("'+49");

    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($path, $this->get('/de/admin/buchungen/export.xlsx')->streamedContent());
    expect(IOFactory::load($path)->getActiveSheet()->getCell('K2')->getValue())->toBe('+49 170 1234567');
});
