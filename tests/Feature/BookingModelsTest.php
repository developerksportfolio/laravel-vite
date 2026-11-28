<?php

use App\Enums\Availability;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

it('verwaltet mehrere Teilnehmer pro Konto', function () {
    $user = User::factory()->create();
    Participant::factory()->for($user)->create(['first_name' => 'Lena', 'birth_date' => now()->subYears(7)]);
    Participant::factory()->for($user)->create(['first_name' => 'Max', 'birth_date' => null]);

    expect($user->participants)->toHaveCount(2)
        ->and($user->participants->firstWhere('first_name', 'Lena')->age)->toBe(7)
        ->and($user->participants->firstWhere('first_name', 'Max')->age)->toBeNull();
});

it('zählt nur bestätigte Buchungen als belegt', function () {
    $date = CourseDate::factory()->create(['capacity' => 4, 'waitlist_capacity' => 3]);
    Booking::factory()->for($date)->count(2)->create(['status' => BookingStatus::Confirmed]);
    Booking::factory()->for($date)->create(['status' => BookingStatus::Cancelled]);
    Booking::factory()->for($date)->create(['status' => BookingStatus::Waitlist, 'waitlist_position' => 1]);

    $loaded = CourseDate::withBookingCounts()->find($date->id);

    expect($loaded->confirmedCount())->toBe(2)
        ->and($loaded->waitlistCount())->toBe(1)
        ->and($loaded->freeSpots())->toBe(2)
        // Solange jemand wartet, wird niemand vorgezogen → Anzeige „Warteliste“ (Fairness-Regel, Etappe 5)
        ->and($loaded->availability())->toBe(Availability::Waitlist)
        ->and($date->fresh()->freeSpots())->toBe(2);
});

it('verhindert doppelte Buchung desselben Teilnehmers für einen Termin', function () {
    $b = Booking::factory()->create();
    Booking::factory()->create(['course_date_id' => $b->course_date_id, 'participant_id' => $b->participant_id]);
})->throws(UniqueConstraintViolationException::class);

it('schützt Buchungen vor stillem Löschen über Termin oder Teilnehmer', function (string $what) {
    $b = Booking::factory()->create();

    expect(fn () => $what === 'date' ? $b->courseDate->delete() : $b->participant->delete())
        ->toThrow(QueryException::class);
    expect(Booking::count())->toBe(1);
})->with(['date', 'participant']);

it('löscht Teilnehmer ohne Buchungen mit dem Konto', function () {
    $p = Participant::factory()->create();
    $p->user->delete();

    expect(Participant::count())->toBe(0);
});
