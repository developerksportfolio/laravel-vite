<?php

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\BookingConfirmed;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->actingAs(User::factory()->mitarbeiter()->create());
    $this->kunde = User::factory()->create(['email' => 'familie@example.at']);
    [$this->p1, $this->p2] = Participant::factory()->count(2)->for($this->kunde)->create()->all();
});

function adminBuchen(CourseDate $date, array $data)
{
    return test()->post(route('admin.courses.dates.participants.store', [$date->course, $date]), $data);
}

it('zeigt die Teilnehmer eines Kontos zur Auswahl', function () {
    $date = CourseDate::factory()->create();

    $this->get(route('admin.courses.dates.participants.index', [$date->course, $date, 'kunde' => 'FAMILIE@example.at']))
        ->assertOk()->assertSee($this->p1->full_name)->assertSee($this->p2->full_name);

    $this->get(route('admin.courses.dates.participants.index', [$date->course, $date, 'kunde' => 'unbekannt@example.at']))
        ->assertOk()->assertSee('Kein Konto mit dieser E-Mail');
});

it('bucht als Admin bis zur Gesamtkapazität und dann auf die Warteliste', function () {
    $date = CourseDate::factory()->create(['capacity' => 2, 'extra_capacity' => 1, 'waitlist_capacity' => 0, 'price_cents' => 4500, 'starts_on' => today()->addWeek()]);
    Booking::factory()->for($date)->create();

    adminBuchen($date, ['participant_ids' => [$this->p1->id, $this->p2->id]])->assertRedirect();

    $b1 = $this->p1->bookings()->sole();
    $b2 = $this->p2->bookings()->sole();
    expect([$b1->status, $b1->source, $b1->price_cents, $b1->terms_accepted_at])->toBe([BookingStatus::Confirmed, BookingSource::Admin, 4500, null])
        ->and([$b2->status, $b2->waitlist_position])->toBe([BookingStatus::Waitlist, 1]);
});

it('meldet bereits gebuchte Teilnehmer und bucht auch vergangene oder nicht online buchbare Termine', function () {
    $date = CourseDate::factory()->create(['capacity' => 5, 'starts_on' => today()->subWeek(), 'is_bookable_online' => false]);
    Booking::factory()->for($date)->for($this->p1)->create();

    adminBuchen($date, ['participant_ids' => [$this->p1->id, $this->p2->id]])
        ->assertSessionHas('status', fn (string $s) => str_contains($s, '1 bestätigt') && str_contains($s, $this->p1->full_name));

    expect($this->p2->bookings()->sole()->status)->toBe(BookingStatus::Confirmed)
        ->and($this->p1->bookings()->count())->toBe(1);
});

it('belebt eine stornierte Buchung wieder', function () {
    $date = CourseDate::factory()->create(['capacity' => 5]);
    $alt = Booking::factory()->for($date)->for($this->p1)->create(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);

    adminBuchen($date, ['participant_ids' => [$this->p1->id]]);

    expect($alt->refresh()->status)->toBe(BookingStatus::Confirmed)->and($alt->cancelled_at)->toBeNull();
});

it('lehnt Teilnehmer verschiedener Konten in einem Vorgang ab', function () {
    $date = CourseDate::factory()->create(['capacity' => 5]);
    $fremd = Participant::factory()->create();

    adminBuchen($date, ['participant_ids' => [$this->p1->id, $fremd->id]])->assertSessionHasErrors('participant_ids');
    expect(Booking::count())->toBe(0);
});

it('schickt die Bestätigung nur auf Wunsch', function () {
    Notification::fake();
    $date = CourseDate::factory()->create(['capacity' => 5, 'starts_on' => today()->addWeek()]);

    adminBuchen($date, ['participant_ids' => [$this->p1->id]]);
    Notification::assertNothingSent();

    adminBuchen($date, ['participant_ids' => [$this->p2->id], 'notify' => '1']);
    Notification::assertSentTo($this->kunde, BookingConfirmed::class);
});
