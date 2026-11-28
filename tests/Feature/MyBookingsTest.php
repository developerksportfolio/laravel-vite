<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->kind = Participant::factory()->for($this->user)->create(['first_name' => 'Lena']);
});

it('zeigt kommende, vergangene und stornierte Buchungen getrennt', function () {
    $mk = fn (array $date, array $b = []) => Booking::factory()->for(CourseDate::factory()->create($date))->for($this->kind)->create($b);
    $mk(['starts_on' => now()->addWeek()])->courseDate->course->update(['title' => 'Kommender Kurs']);
    $mk(['starts_on' => now()->addWeeks(2)], ['status' => BookingStatus::Waitlist, 'waitlist_position' => 3])->courseDate->course->update(['title' => 'Wartekurs']);
    $mk(['starts_on' => now()->subMonth()])->courseDate->course->update(['title' => 'Alter Kurs']);
    $mk(['starts_on' => now()->addWeek()], ['status' => BookingStatus::Cancelled])->courseDate->course->update(['title' => 'Abgesagter Kurs']);

    $this->actingAs($this->user)->get('/de/konto')->assertOk()
        ->assertSeeInOrder(['Kommende Buchungen', 'Kommender Kurs', 'Wartekurs', 'Vergangene Buchungen', 'Alter Kurs', 'Stornierte Buchungen', 'Abgesagter Kurs'])
        ->assertSee('Warteliste – Platz 3')->assertSee('Lena');
});

it('zeigt Stornieren nur vor der Frist', function () {
    $ok = Booking::factory()->for(CourseDate::factory()->create(['starts_on' => now()->addWeeks(2), 'cancel_until' => now()->addWeek()]))->for($this->kind)->create();
    $late = Booking::factory()->for(CourseDate::factory()->create(['starts_on' => now()->addDays(2), 'cancel_until' => now()->subDay()]))->for($this->kind)->create();

    $html = $this->actingAs($this->user)->get('/de/konto')->getContent();

    expect($html)->toContain(route('account.bookings.cancel', $ok))
        ->not->toContain(route('account.bookings.cancel', $late))
        ->toContain('Stornierung nur über uns');
});

it('zeigt einen Leerzustand', function () {
    $this->actingAs($this->user)->get('/de/konto')->assertSee('Du hast noch keine Buchungen.');
});

it('liefert das PDF nur dem Besitzer', function () {
    $b = Booking::factory()->for(CourseDate::factory()->create(['starts_on' => now()->addWeek()]))->for($this->kind)->create();

    $this->actingAs($this->user)->get("/de/konto/buchungen/{$b->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs(User::factory()->create())->get("/de/konto/buchungen/{$b->id}/pdf")->assertForbidden();
});

it('liefert kein PDF für stornierte Buchungen', function () {
    $b = Booking::factory()->for(CourseDate::factory()->create(['starts_on' => now()->addWeek()]))->for($this->kind)->create(['status' => BookingStatus::Cancelled]);

    $this->actingAs($this->user)->get("/de/konto/buchungen/{$b->id}/pdf")->assertNotFound();
});
