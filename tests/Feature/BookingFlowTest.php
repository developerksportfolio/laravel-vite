<?php

use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\BookingConfirmed;
use App\Notifications\BookingReceivedForProvider;
use App\Support\Settings;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->user = User::factory()->create(['name' => 'Eva Berger']);
    $this->kind = Participant::factory()->for($this->user)->create(['first_name' => 'Lena']);
    $this->date = CourseDate::factory()->create(['capacity' => 5, 'starts_on' => now()->addWeek()]);
});

function buchen(array $overrides = []): array
{
    return array_merge(['participant_ids' => [test()->kind->id], 'phone' => '+43 660 1234567', 'terms' => '1'], $overrides);
}

it('verlangt Anmeldung', function () {
    $this->get("/de/buchen/{$this->date->id}")->assertRedirect(route('login'));
});

it('zeigt das Formular mit den eigenen Teilnehmern', function () {
    $this->actingAs($this->user)->get("/de/buchen/{$this->date->id}")->assertOk()
        ->assertSee($this->date->course->title)->assertSee('Lena')->assertSee('Eva')
        ->assertSee('Verbindlich buchen')->assertSee('name="terms"', false);
});

it('bucht, speichert das Telefon und benachrichtigt Kunde und Anbieter', function () {
    app(Settings::class)->set('contact_email', 'anbieter@example.test');

    $this->actingAs($this->user)->post("/de/buchen/{$this->date->id}", buchen())
        ->assertRedirect(route('account'))->assertSessionHas('status');

    expect(Booking::sole()->participant_id)->toBe($this->kind->id)
        ->and($this->user->fresh()->phone)->toBe('+43 660 1234567');
    Notification::assertSentTo($this->user, BookingConfirmed::class);
    Notification::assertSentOnDemand(BookingReceivedForProvider::class, fn ($n, $ch, $notifiable) => $notifiable->routes['mail'] === 'anbieter@example.test');
});

it('verlangt AGB, Telefon und mindestens einen Teilnehmer', function () {
    $this->actingAs($this->user)->post("/de/buchen/{$this->date->id}", ['participant_ids' => [], 'phone' => '', 'terms' => null])
        ->assertSessionHasErrors(['participant_ids', 'phone', 'terms']);

    expect(Booking::count())->toBe(0);
});

it('weist fremde Teilnehmer ab', function () {
    $fremd = Participant::factory()->create();

    $this->actingAs($this->user)->post("/de/buchen/{$this->date->id}", buchen(['participant_ids' => [$this->kind->id, $fremd->id]]))
        ->assertSessionHasErrors('booking');

    expect(Booking::count())->toBe(0);
    Notification::assertNothingSent();
});

it('meldet doppelte Buchung freundlich', function () {
    $this->actingAs($this->user)->post("/de/buchen/{$this->date->id}", buchen());
    $this->actingAs($this->user)->post("/de/buchen/{$this->date->id}", buchen())
        ->assertSessionHas('status', fn ($s) => str_contains($s, 'bereits gebucht'));

    expect(Booking::count())->toBe(1);
});

it('zeigt für nicht buchbare Termine einen Hinweis statt Formular', function () {
    $this->date->update(['is_bookable_online' => false]);

    $this->actingAs($this->user)->get("/de/buchen/{$this->date->id}")->assertOk()
        ->assertSee('nicht online buchbar')->assertDontSee('Verbindlich buchen');
});

it('liefert 404 für vergangene Termine und unveröffentlichte Kurse', function () {
    $this->date->update(['starts_on' => now()->subDay()]);
    $this->actingAs($this->user)->get("/de/buchen/{$this->date->id}")->assertNotFound();

    $hidden = CourseDate::factory()->create(['starts_on' => now()->addWeek()]);
    $hidden->course->update(['is_published' => false]);
    $this->actingAs($this->user)->get("/de/buchen/{$hidden->id}")->assertNotFound();
});

it('hängt der Bestätigung ein PDF an', function () {
    $this->actingAs($this->user)->post("/de/buchen/{$this->date->id}", buchen());

    Notification::assertSentTo($this->user, BookingConfirmed::class, function (BookingConfirmed $n) {
        $mail = $n->toMail($this->user);

        return count($mail->rawAttachments) === 1 && str_starts_with($mail->rawAttachments[0]['data'], '%PDF');
    });
});

it('plant die Queue-Verarbeitung per Scheduler ein', function () {
    $events = collect(app(Schedule::class)->events())->map->command;

    expect($events->contains(fn ($c) => str_contains((string) $c, 'queue:work') && str_contains((string) $c, '--stop-when-empty')))->toBeTrue();
});
