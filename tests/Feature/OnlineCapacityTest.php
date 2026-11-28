<?php

use App\Enums\Availability;
use App\Enums\BookingSource;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\User;

it('hält Zusatzplätze aus dem Online-Kontingent heraus', function () {
    $date = CourseDate::factory()->create(['capacity' => 10, 'extra_capacity' => 2]);
    Booking::factory()->count(7)->for($date)->create();

    expect($date->fresh()->freeSpots())->toBe(1)
        ->and($date->fresh()->availability())->toBe(Availability::AlmostFull);
});

it('lässt Admin-Buchungen zuerst die Zusatzplätze belegen', function () {
    $date = CourseDate::factory()->create(['capacity' => 10, 'extra_capacity' => 2]);
    Booking::factory()->count(2)->for($date)->create(['source' => BookingSource::Admin]);
    expect($date->fresh()->freeSpots())->toBe(8);

    Booking::factory()->count(3)->for($date)->create(['source' => BookingSource::Admin]);
    expect($date->fresh()->freeSpots())->toBe(5);
});

it('liefert dieselben Werte mit vorgeladenen Zählern', function () {
    $date = CourseDate::factory()->create(['capacity' => 10, 'extra_capacity' => 2]);
    Booking::factory()->count(3)->for($date)->create();
    Booking::factory()->for($date)->create(['source' => BookingSource::Admin]);

    expect(CourseDate::withBookingCounts()->find($date->id)->freeSpots())->toBe($date->fresh()->freeSpots())->toBe(5);
});

it('erlaubt Online-Storno nur strikt vor der Frist', function (int $daysUntilDeadline, bool $ok) {
    $date = CourseDate::factory()->create(['starts_on' => now()->addDays(10), 'cancel_until' => now()->addDays($daysUntilDeadline)]);
    $booking = Booking::factory()->for($date)->create();

    expect($booking->isCancellableOnline())->toBe($ok);
})->with(['morgen' => [1, true], 'heute' => [0, false], 'gestern' => [-1, false]]);

it('nimmt den Kursbeginn als Frist, wenn keine gesetzt ist', function () {
    $booking = Booking::factory()->for(CourseDate::factory()->create(['starts_on' => now()->addDay(), 'cancel_until' => null]))->create();
    expect($booking->isCancellableOnline())->toBeTrue();

    $today = Booking::factory()->for(CourseDate::factory()->create(['starts_on' => now(), 'cancel_until' => null]))->create();
    expect($today->isCancellableOnline())->toBeFalse();
});

it('legt bei der Registrierung den Kontoinhaber als Teilnehmer an', function () {
    $this->post('/de/register', ['name' => 'Anna Maria Huber', 'email' => 'anna@example.com', 'password' => 'geheim-Passwort-123', 'password_confirmation' => 'geheim-Passwort-123']);

    $p = User::sole()->participants()->sole();
    expect([$p->first_name, $p->last_name, $p->is_account_holder])->toBe(['Anna Maria', 'Huber', true]);
});

it('liefert den Kontoinhaber genau einmal', function () {
    $user = User::factory()->create(['name' => 'Cher']);
    $user->accountHolder();
    $user->accountHolder();

    expect($user->participants()->count())->toBe(1)->and($user->accountHolder()->first_name)->toBe('Cher');
});
