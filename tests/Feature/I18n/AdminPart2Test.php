<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\Trainer;
use App\Models\User;
use App\Routing\LocalizedRoutes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

require_once dirname(__DIR__, 2).'/Support/i18n.php';
require_once dirname(__DIR__, 2).'/Support/adminPages.php';

it('zeigt Admin Teil 2 auf Englisch ohne deutsche Reste', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    $reste = deutscheReste('en');

    foreach (adminSeitenTeil2() as $url) {
        $html = $this->get(pfad('en', $url))->assertOk()->getContent();
        $html = sichtbarerText($html);
        foreach ($reste as $text) {
            expect(str_contains($html, e($text)))->toBeFalse("„{$text}“ auf {$url}");
        }
    }
});

it('zeigt Admin Teil 2 auf Albanisch ohne deutsche Reste', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'sq']));
    $reste = deutscheReste('sq');

    foreach (adminSeitenTeil2() as $url) {
        $html = $this->get(pfad('sq', $url))->assertOk()->getContent();
        $html = sichtbarerText($html);
        foreach ($reste as $text) {
            expect(str_contains($html, e($text)))->toBeFalse("„{$text}“ auf {$url}");
        }
    }
});

it('filtert auf Englisch weiter mit deutschen Daten-Werten in der URL', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    $warte = Booking::factory()->waitlist()->create();
    $fix = Booking::factory()->create();
    $fix->participant->update(['last_name' => 'Fixbucher']);
    $warte->participant->update(['last_name' => 'Wartender']);

    $this->get(pfad('en', '/admin/buchungen'))->assertSee('Waiting list')->assertSee('value="waitlist"', false);
    $this->get(pfad('en', '/admin/buchungen?status=waitlist'))->assertSee('Wartender')->assertDontSee('Fixbucher');
});

it('setzt Namen in Bestätigungsfragen ein und meldet Zahlungen auf Albanisch', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    $b = Booking::factory()->create(['price_cents' => 8900]);
    $b->participant->update(['first_name' => 'Lena', 'last_name' => 'Graf']);

    $html = $this->get(pfad('en', "/admin/buchungen/{$b->id}"))->assertOk()->getContent();
    expect($html)->toContain('Lena Graf')->not->toContain(':name')->not->toContain('stornieren?');

    $this->actingAs(User::factory()->admin()->create(['locale' => 'sq']));
    $this->post(pfad('sq', "/admin/buchungen/{$b->id}/zahlungen"), ['type' => 'payment', 'amount' => '89,00', 'booked_on' => today()->toDateString(), 'method' => 'Bar'])
        ->assertRedirect();
    expect(session('status'))->not->toContain('gespeichert');
});

it('exportiert auf Englisch mit englischen Köpfen und Punkt-Beträgen, Deutsch bleibt gleich', function () {
    $b = Booking::factory()->create(['price_cents' => 8900]);
    $b->participant->update(['first_name' => '=HYPERLINK("http://x")']);

    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    $en = $this->get(pfad('en', '/admin/buchungen/export.csv'))->assertOk()->streamedContent();
    expect($en)->toStartWith("\u{FEFF}\"Booking no.\";Course;")->toContain('89.00')->toContain("'=HYPERLINK");

    $this->actingAs(User::factory()->admin()->create(['locale' => 'de']));
    expect($this->get('/de/admin/buchungen/export.csv')->streamedContent())->toStartWith("\u{FEFF}Buchungs-Nr.;Kurs;")->toContain('89,00');
});

it('liefert die Import-Vorlage auf Albanisch und liest englische Kopfzeilen', function () {
    Notification::fake();
    $this->actingAs(User::factory()->admin()->create(['locale' => 'sq']));
    expect($this->get(LocalizedRoutes::urlFor('sq', 'admin.import.template'))->assertOk()->streamedContent())->toStartWith("\u{FEFF}Emri;Mbiemri;Email");

    $date = CourseDate::factory()->create(['capacity' => 10, 'starts_on' => today()->addWeek()]);
    $path = tempnam(sys_get_temp_dir(), 'imp');
    file_put_contents($path, "First name;Last name;Email;Date of birth;Phone\nMia;Berger;mia@example.at;2015-03-05;0660 1\n");
    $this->post(LocalizedRoutes::urlFor('sq', 'admin.courses.dates.participants.import.store', [$date->course, $date]), ['file' => new UploadedFile($path, 'list.csv', null, null, true)])
        ->assertSessionHasNoErrors();
    expect(Participant::where('last_name', 'Berger')->exists())->toBeTrue()
        ->and(Booking::where('course_date_id', $date->id)->where('status', BookingStatus::Confirmed)->count())->toBe(1);
});

it('meldet Importfehler auf Englisch mit Zeilennummer', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    $date = CourseDate::factory()->create(['capacity' => 10, 'starts_on' => today()->addWeek()]);
    $path = tempnam(sys_get_temp_dir(), 'imp');
    file_put_contents($path, "First name;Last name;Email\nAnna;Huber;anna@example.at\nBen;;ben@example.at\n");

    $this->post(LocalizedRoutes::urlFor('en', 'admin.courses.dates.participants.import.store', [$date->course, $date]), ['file' => new UploadedFile($path, 'list.csv', null, null, true)])
        ->assertSessionHasErrors(['file' => 'Line 3: Last name is missing.']);
});

it('zeigt den Trainer-Bereich auf Albanisch', function () {
    $user = User::factory()->trainer()->create(['locale' => 'sq']);
    $trainer = Trainer::factory()->create(['user_id' => $user->id]);
    CourseDate::factory()->create(['trainer_id' => $trainer->id, 'starts_on' => now()->addWeek()]);
    $reste = deutscheReste('sq');

    $this->actingAs($user->fresh());
    foreach (['/admin/mein-bereich/termine', '/admin/mein-bereich/abrechnungen', '/admin/mein-bereich/abrechnungen/neu', '/admin/mein-bereich/bankdaten'] as $url) {
        $html = $this->get(pfad('sq', $url))->assertOk()->getContent();
        $html = sichtbarerText($html);
        foreach ($reste as $text) {
            expect(str_contains($html, e($text)))->toBeFalse("„{$text}“ auf {$url}");
        }
    }
});
