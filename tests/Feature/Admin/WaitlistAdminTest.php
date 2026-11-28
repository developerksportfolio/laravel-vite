<?php

use App\Actions\Bookings\CancelBooking;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\User;
use App\Notifications\WaitlistPromoted;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->actingAs(User::factory()->mitarbeiter()->create());
    $this->date = CourseDate::factory()->create(['capacity' => 1, 'waitlist_capacity' => 5, 'starts_on' => today()->addWeek()]);
    $this->course = $this->date->course;
});

function teilnehmerRoute(string $name, array $extra = []): string
{
    return route("admin.courses.dates.participants.$name", [test()->course, test()->date, ...$extra]);
}

it('zeigt bestätigte und wartende Teilnehmer eines Termins', function () {
    $b = Booking::factory()->for($this->date)->create();
    $b->participant->update(['first_name' => 'Berta', 'last_name' => 'Bestätigt']);
    $w = Booking::factory()->for($this->date)->waitlist()->create();
    $w->participant->update(['first_name' => 'Walter', 'last_name' => 'Wartend']);

    $this->get(teilnehmerRoute('index'))->assertOk()
        ->assertSeeInOrder(['Berta Bestätigt', 'Warteliste', 'Walter Wartend'])
        ->assertSee('1 / 1');
});

it('ändert die Reihenfolge der Warteliste', function () {
    $a = Booking::factory()->for($this->date)->waitlist(1)->create();
    $b = Booking::factory()->for($this->date)->waitlist(2)->create();

    $this->post(teilnehmerRoute('down', [$a]))->assertRedirect(teilnehmerRoute('index'));
    expect([$a->refresh()->waitlist_position, $b->refresh()->waitlist_position])->toBe([2, 1]);

    $this->post(teilnehmerRoute('down', [$a]));
    expect($a->refresh()->waitlist_position)->toBe(2);

    $this->post(teilnehmerRoute('up', [$a]));
    expect([$a->refresh()->waitlist_position, $b->refresh()->waitlist_position])->toBe([1, 2]);
});

it('lässt manuell nachrücken, auch über das Online-Kontingent hinaus', function () {
    Notification::fake();
    $this->date->update(['capacity' => 3, 'extra_capacity' => 1]);
    Booking::factory()->for($this->date)->count(2)->create(['source' => BookingSource::Online]);
    $w = Booking::factory()->for($this->date)->waitlist()->create();

    $this->post(teilnehmerRoute('promote', [$w]))->assertRedirect();

    expect($w->refresh()->status)->toBe(BookingStatus::Confirmed)->and($w->waitlist_position)->toBeNull();
    Notification::assertSentTo($w->participant->user, WaitlistPromoted::class);
});

it('lehnt Nachrücken ab, wenn der Termin voll ist', function () {
    Notification::fake();
    Booking::factory()->for($this->date)->create();
    $w = Booking::factory()->for($this->date)->waitlist()->create();

    $this->post(teilnehmerRoute('promote', [$w]))->assertSessionHasErrors(['date' => 'Termin ist voll – erst Kapazität erhöhen.']);

    expect($w->refresh()->status)->toBe(BookingStatus::Waitlist);
    Notification::assertNothingSent();
});

it('pausiert das Nachrücken und rückt beim Einschalten nach', function () {
    Notification::fake();
    $b = Booking::factory()->for($this->date)->create();
    $w = Booking::factory()->for($this->date)->waitlist()->create();

    $this->put(teilnehmerRoute('autoAdvance'), ['auto_advance_waitlist' => '0'])->assertRedirect();
    app(CancelBooking::class)->handle($b);
    expect($w->refresh()->status)->toBe(BookingStatus::Waitlist);

    $this->put(teilnehmerRoute('autoAdvance'), ['auto_advance_waitlist' => '1']);
    expect($w->refresh()->status)->toBe(BookingStatus::Confirmed)->and($this->date->refresh()->auto_advance_waitlist)->toBeTrue();
});

it('verweigert Buchungen eines fremden Termins', function () {
    $fremd = Booking::factory()->waitlist()->create();

    $this->post(teilnehmerRoute('promote', [$fremd]))->assertNotFound();
    $this->post(teilnehmerRoute('up', [$fremd]))->assertNotFound();
});
