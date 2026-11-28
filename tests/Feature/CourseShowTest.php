<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Location;
use App\Models\Trainer;

it('zeigt Kursdetails und kommende Termine', function () {
    $course = Course::factory()->create(['title' => 'Seepferdchen', 'description' => '<p>Sicher <strong>schwimmen</strong></p>', 'age_group' => '5–7 Jahre']);
    $loc = Location::factory()->create(['name' => 'Hallenbad West', 'street' => 'Hauptstraße 1', 'zip_code' => '6020', 'city' => 'Innsbruck']);
    $trainer = Trainer::factory()->create(['first_name' => 'Anna', 'last_name' => 'Huber']);
    CourseDate::factory()->for($course)->create(['starts_on' => now()->addWeek(), 'location_id' => $loc->id, 'trainer_id' => $trainer->id, 'price_cents' => 8900]);
    CourseDate::factory()->for($course)->create(['starts_on' => now()->subWeek(), 'info' => 'ALTER TERMIN']);

    $this->get("/de/kurse/{$course->slug}")->assertOk()
        ->assertSee('Seepferdchen')->assertSee('<strong>schwimmen</strong>', false)->assertSee('5–7 Jahre')
        ->assertSee('Hallenbad West, Hauptstraße 1, 6020 Innsbruck')->assertSee('Anna Huber')
        ->assertSee("€\u{00A0}89,00", false)->assertSee('Jetzt buchen')->assertDontSee('ALTER TERMIN');
});

it('zeigt je nach Platzstatus den passenden Button', function (int $cap, int $wcap, int $confirmed, bool $online, string $text) {
    $date = CourseDate::factory()->create(['capacity' => $cap, 'waitlist_capacity' => $wcap, 'is_bookable_online' => $online, 'starts_on' => now()->addWeek()]);
    Booking::factory()->count($confirmed)->for($date)->create(['status' => BookingStatus::Confirmed]);

    $this->get("/de/kurse/{$date->course->slug}")->assertSee($text);
})->with([
    'frei' => [10, 5, 2, true, 'Jetzt buchen'],
    'Warteliste' => [2, 5, 2, true, 'Auf die Warteliste'],
    'ausgebucht' => [2, 0, 2, true, 'Ausgebucht'],
    'nur vor Ort' => [10, 5, 0, false, 'Anmeldung nur vor Ort'],
]);

it('meldet fehlende Termine', function () {
    $course = Course::factory()->create();

    $this->get("/de/kurse/{$course->slug}")->assertOk()->assertSee('Derzeit keine Termine');
});

it('liefert 404 für unveröffentlichte oder unbekannte Kurse', function () {
    $this->get('/de/kurse/'.Course::factory()->create(['is_published' => false])->slug)->assertNotFound();
    $this->get('/de/kurse/gibt-es-nicht')->assertNotFound();
});

it('zeigt Beschreibung, Kursziel und Voraussetzungen rechts unter den Kurzinfos', function () {
    $course = Course::factory()->create(['duration' => '8 Einheiten', 'description' => '<p>Beschreibungstext</p>', 'goal' => '<p>Zieltext</p>', 'requirements' => '<p>Badehose</p>']);

    $html = $this->get("/de/kurse/{$course->slug}")->assertOk()->getContent();
    $aside = substr($html, (int) strpos($html, '<aside'), (int) strpos($html, '</aside>') - (int) strpos($html, '<aside'));

    expect($aside)->toContain('8 Einheiten')->toContain('Beschreibungstext')->toContain('Zieltext')->toContain('Badehose')
        ->and(strpos($aside, '8 Einheiten'))->toBeLessThan(strpos($aside, 'Beschreibungstext'));
});
