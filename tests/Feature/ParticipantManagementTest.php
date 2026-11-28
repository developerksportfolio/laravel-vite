<?php

use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;

beforeEach(fn () => $this->user = User::factory()->create(['name' => 'Eva Berger']));

it('zeigt die eigenen Teilnehmer inkl. Kontoinhaber', function () {
    Participant::factory()->for($this->user)->create(['first_name' => 'Lena']);
    Participant::factory()->create(['first_name' => 'Fremdkind']);

    $this->actingAs($this->user)->get('/de/konto/teilnehmer')->assertOk()
        ->assertSee('Eva')->assertSee('Lena')->assertDontSee('Fremdkind');
});

it('legt einen Teilnehmer an und kehrt zur Buchung zurück', function () {
    $date = CourseDate::factory()->create(['starts_on' => now()->addWeek()]);

    $this->actingAs($this->user)
        ->post("/de/konto/teilnehmer?termin={$date->id}", ['first_name' => 'Jonas', 'last_name' => 'Berger', 'birth_date' => now()->subYears(6)->toDateString()])
        ->assertRedirect(route('bookings.create', $date));

    expect($this->user->participants()->where('first_name', 'Jonas')->exists())->toBeTrue();
});

it('validiert Pflichtfelder und Geburtsdatum', function () {
    $this->actingAs($this->user)->post('/de/konto/teilnehmer', ['first_name' => '', 'last_name' => 'X', 'birth_date' => now()->addDay()->toDateString()])
        ->assertSessionHasErrors(['first_name', 'birth_date']);
});

it('verbietet Zugriff auf fremde Teilnehmer', function () {
    $fremd = Participant::factory()->create();

    $this->actingAs($this->user)->get("/de/konto/teilnehmer/{$fremd->id}/bearbeiten")->assertForbidden();
    $this->actingAs($this->user)->put("/de/konto/teilnehmer/{$fremd->id}", ['first_name' => 'X', 'last_name' => 'Y'])->assertForbidden();
    $this->actingAs($this->user)->delete("/de/konto/teilnehmer/{$fremd->id}")->assertForbidden();
});

it('schützt Kontoinhaber und Teilnehmer mit Buchungen vor dem Löschen', function () {
    $holder = $this->user->accountHolder();
    $this->actingAs($this->user)->delete("/de/konto/teilnehmer/{$holder->id}")->assertForbidden();

    $kind = Participant::factory()->for($this->user)->create();
    Booking::factory()->for($kind)->create();
    $this->actingAs($this->user)->delete("/de/konto/teilnehmer/{$kind->id}")->assertRedirect()->assertSessionHasErrors();

    expect($kind->fresh())->not->toBeNull();
});

it('löscht Teilnehmer ohne Buchungen', function () {
    $kind = Participant::factory()->for($this->user)->create();

    $this->actingAs($this->user)->delete("/de/konto/teilnehmer/{$kind->id}")->assertRedirect(route('account.participants.index'));

    expect($kind->fresh())->toBeNull();
});

it('bearbeitet einen eigenen Teilnehmer', function () {
    $kind = Participant::factory()->for($this->user)->create(['first_name' => 'Lena']);

    $this->actingAs($this->user)->put("/de/konto/teilnehmer/{$kind->id}", ['first_name' => 'Lena Sophie', 'last_name' => 'Berger', 'notes' => 'Allergie: Nüsse'])
        ->assertRedirect(route('account.participants.index'));

    expect($kind->fresh()->first_name)->toBe('Lena Sophie')->and($kind->fresh()->notes)->toBe('Allergie: Nüsse');
});
