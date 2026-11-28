<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentType;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\BookingCancelled;
use App\Notifications\WaitlistPromoted;
use App\Support\Settings;
use Illuminate\Support\Facades\Notification;

it('löscht ein Konto ohne Buchungen ganz', function () {
    $u = User::factory()->create();
    $u->accountHolder();

    $this->actingAs($u)->delete('/de/konto', ['password' => 'password'])
        ->assertRedirect('/de')->assertSessionHas('status', 'Dein Konto wurde gelöscht.');

    expect(User::find($u->id))->toBeNull()->and(Participant::where('user_id', $u->id)->exists())->toBeFalse();
    $this->assertGuest();
});

it('verlangt das aktuelle Passwort', function () {
    $u = User::factory()->create();

    $this->actingAs($u)->delete('/de/konto', ['password' => 'falsch'])->assertSessionHasErrorsIn('deleteAccount', 'password');

    expect(User::find($u->id))->not->toBeNull();
});

it('anonymisiert ein Konto mit Buchungen, storniert künftige und lässt nachrücken', function () {
    Notification::fake();
    app(Settings::class)->set('contact_email', 'team@example.at');
    $u = User::factory()->create(['phone' => '0660 1', 'city' => 'Wien']);
    $kind = Participant::factory()->for($u)->create(['birth_date' => '2015-01-01', 'notes' => 'Allergie']);

    $vergangen = Booking::factory()->for($kind)->for(CourseDate::factory()->create(['starts_on' => today()->subMonth()]))->create(['note' => 'privat']);
    BookingPayment::factory()->for($vergangen)->create(['type' => PaymentType::Payment]);
    $termin = CourseDate::factory()->create(['capacity' => 1, 'starts_on' => today()->addWeek()]);
    $kuenftig = Booking::factory()->for($kind)->for($termin)->create();
    $w = Booking::factory()->for($termin)->waitlist()->create();

    $this->actingAs($u)->delete('/de/konto', ['password' => 'password'])->assertRedirect('/de');

    $u->refresh();
    expect([$u->name, $u->email, $u->phone, $u->city, $u->isAnonymized()])
        ->toBe(['Gelöschtes Konto', "geloescht-{$u->id}@example.invalid", null, null, true])
        ->and([$kind->refresh()->first_name, $kind->last_name, $kind->birth_date, $kind->notes])->toBe(['Gelöscht', '', null, null])
        ->and($vergangen->refresh()->note)->toBeNull()
        ->and($vergangen->payments()->count())->toBe(1)
        ->and($kuenftig->refresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($w->refresh()->status)->toBe(BookingStatus::Confirmed);

    Notification::assertNothingSentTo($u);
    Notification::assertSentTo($w->participant->user, WaitlistPromoted::class);
    Notification::assertNotSentTo(Notification::route('mail', 'team@example.at'), BookingCancelled::class);

    $this->assertGuest();
    $this->post('/de/login', ['email' => "geloescht-{$u->id}@example.invalid", 'password' => 'password'])->assertSessionHasErrors();
});

it('fragt vor dem Löschen eines Teilnehmers nach', function () {
    $u = User::factory()->create();
    $p = Participant::factory()->for($u)->create(['first_name' => 'Lia', 'last_name' => 'Graf']);

    $this->actingAs($u)->get('/de/konto/teilnehmer')->assertSee('data-confirm="Teilnehmer Lia Graf wirklich löschen?"', false);
});

it('schickt der löschenden Person keine Nachrück-Mail für das eigene Kind', function () {
    Notification::fake();
    $u = User::factory()->create();
    [$a, $b] = Participant::factory()->count(2)->for($u)->create()->all();
    $termin = CourseDate::factory()->create(['capacity' => 1, 'starts_on' => today()->addWeek()]);
    Booking::factory()->for($a)->for($termin)->create();
    Booking::factory()->for($b)->for($termin)->waitlist()->create();

    $this->actingAs($u)->delete('/de/konto', ['password' => 'password']);

    Notification::assertNothingSentTo($u);
});
