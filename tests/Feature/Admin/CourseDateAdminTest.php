<?php

use App\Actions\Bookings\BookCourseDate;
use App\Enums\Availability;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\WaitlistPromoted;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->actingAs(User::factory()->mitarbeiter()->create());
    $this->course = Course::factory()->create();
});

function terminDaten(array $o = []): array
{
    return array_merge(['starts_on' => now()->addWeeks(2)->toDateString(), 'ends_on' => now()->addWeeks(8)->toDateString(),
        'cancel_until' => now()->addWeek()->toDateString(), 'time_from' => '16:00', 'time_to' => '16:45', 'price' => '89,00',
        'capacity' => 10, 'extra_capacity' => 0, 'waitlist_capacity' => 5, 'is_bookable_online' => '1', 'auto_advance_waitlist' => '1'], $o);
}

it('legt einen Termin an und rechnet Preis und Wochentag um', function () {
    $this->post("/de/admin/kurse/{$this->course->id}/termine", terminDaten(['price' => '1.249,50']))->assertRedirect(route('admin.courses.edit', $this->course));

    $d = CourseDate::sole();
    expect($d->price_cents)->toBe(124950)->and($d->weekday)->toBe($d->starts_on->isoWeekday());
});

it('validiert Zeiten, Fristen und Preis', function () {
    $this->post("/de/admin/kurse/{$this->course->id}/termine", terminDaten(['time_to' => '15:00', 'cancel_until' => now()->addWeeks(3)->toDateString(), 'price' => 'abc', 'extra_capacity' => 20]))
        ->assertSessionHasErrors(['time_to', 'cancel_until', 'price', 'extra_capacity']);
});

it('lehnt eine Kapazität unter den belegten Plätzen ab', function () {
    $d = CourseDate::factory()->for($this->course)->create(['capacity' => 5]);
    Booking::factory()->count(4)->for($d)->create();

    $this->put("/de/admin/kurse/{$this->course->id}/termine/{$d->id}", terminDaten(['capacity' => 3]))
        ->assertSessionHasErrors(['capacity' => 'Es sind bereits 4 Plätze belegt.']);

    expect($d->fresh()->capacity)->toBe(5);
});

it('lässt nach einer Kapazitätserhöhung die Warteliste nachrücken', function () {
    $d = CourseDate::factory()->for($this->course)->create(['capacity' => 1, 'starts_on' => now()->addWeeks(2)]);
    Booking::factory()->for($d)->create();
    $w = Booking::factory()->for($d)->create(['status' => BookingStatus::Waitlist, 'waitlist_position' => 1]);

    $this->put("/de/admin/kurse/{$this->course->id}/termine/{$d->id}", terminDaten(['capacity' => 2]))->assertSessionHasNoErrors();

    expect($w->fresh()->status)->toBe(BookingStatus::Confirmed);
    Notification::assertSentTo($w->participant->user, WaitlistPromoted::class);
});

it('lässt Neubucher Wartende nicht überholen, wenn das Nachrücken pausiert ist', function () {
    $d = CourseDate::factory()->for($this->course)->create(['capacity' => 2, 'auto_advance_waitlist' => false, 'starts_on' => now()->addWeeks(2)]);
    Booking::factory()->for($d)->create(['status' => BookingStatus::Waitlist, 'waitlist_position' => 1]);
    expect($d->fresh()->availability())->toBe(Availability::Waitlist);

    $kunde = User::factory()->create();
    $p = Participant::factory()->for($kunde)->create();
    $r = app(BookCourseDate::class)->handle($kunde, $d, [$p->id]);

    expect(count($r->confirmed))->toBe(0)->and($r->waitlisted[0]->waitlist_position)->toBe(2);
});

it('verhindert das Löschen von Terminen mit Buchungen und nutzt Vorlagen', function () {
    $d = CourseDate::factory()->for($this->course)->create(['capacity' => 12, 'price_cents' => 6900]);
    Booking::factory()->for($d)->create(['status' => BookingStatus::Cancelled]);

    $this->delete("/de/admin/kurse/{$this->course->id}/termine/{$d->id}")->assertSessionHasErrors();
    $this->get("/de/admin/kurse/{$this->course->id}/termine/neu?von={$d->id}")->assertOk()->assertSee('value="12"', false)->assertSee('69,00');

    $fremd = CourseDate::factory()->create();
    $this->get("/de/admin/kurse/{$this->course->id}/termine/{$fremd->id}/bearbeiten")->assertNotFound();
});
