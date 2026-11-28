<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\BookingCancelled;
use App\Notifications\WaitlistPromoted;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->user = User::factory()->create();
    $this->date = CourseDate::factory()->create(['capacity' => 1, 'waitlist_capacity' => 5, 'starts_on' => now()->addWeeks(2), 'cancel_until' => now()->addWeek()]);
    $this->booking = Booking::factory()->for($this->date)->for(Participant::factory()->for($this->user))->create();
});

it('storniert vor der Frist und lässt den Ersten der Warteliste nachrücken', function () {
    $w1 = Booking::factory()->for($this->date)->create(['status' => BookingStatus::Waitlist, 'waitlist_position' => 1]);
    $w2 = Booking::factory()->for($this->date)->create(['status' => BookingStatus::Waitlist, 'waitlist_position' => 2]);

    $this->actingAs($this->user)->post("/de/konto/buchungen/{$this->booking->id}/stornieren")->assertRedirect(route('account'));

    expect($this->booking->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($w1->fresh()->status)->toBe(BookingStatus::Confirmed)
        ->and($w1->fresh()->waitlist_position)->toBeNull()
        ->and($w2->fresh()->waitlist_position)->toBe(1);
    Notification::assertSentTo($w1->participant->user, WaitlistPromoted::class);
    Notification::assertSentTo($this->user, BookingCancelled::class);
});

it('nummeriert die Warteliste neu, wenn ein Wartender storniert', function () {
    $mine = Booking::factory()->for($this->date)->for(Participant::factory()->for($this->user))->create(['status' => BookingStatus::Waitlist, 'waitlist_position' => 1]);
    $other = Booking::factory()->for($this->date)->create(['status' => BookingStatus::Waitlist, 'waitlist_position' => 2]);

    $this->actingAs($this->user)->post("/de/konto/buchungen/{$mine->id}/stornieren");

    expect($other->fresh()->waitlist_position)->toBe(1);
    Notification::assertNotSentTo($other->participant->user, WaitlistPromoted::class);
});

it('verweigert Storno am Tag der Frist und danach', function () {
    $this->date->update(['cancel_until' => now()->toDateString()]);

    $this->actingAs($this->user)->post("/de/konto/buchungen/{$this->booking->id}/stornieren")->assertForbidden();

    expect($this->booking->fresh()->status)->toBe(BookingStatus::Confirmed);
});

it('verweigert Storno fremder Buchungen', function () {
    $this->actingAs(User::factory()->create())->post("/de/konto/buchungen/{$this->booking->id}/stornieren")->assertForbidden();
});

it('bleibt bei doppeltem Storno ruhig', function () {
    $this->actingAs($this->user)->post("/de/konto/buchungen/{$this->booking->id}/stornieren");
    $this->actingAs($this->user)->post("/de/konto/buchungen/{$this->booking->id}/stornieren")->assertForbidden();

    expect(Booking::where('status', 'cancelled')->count())->toBe(1);
});
