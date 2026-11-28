<?php

use App\Enums\Role;
use App\Models\Booking;
use App\Models\Participant;
use App\Models\User;

beforeEach(fn () => $this->actingAs(User::factory()->mitarbeiter()->create()));

it('listet und sucht Konten mit Filter nach Rolle', function () {
    User::factory()->create(['name' => 'Eva Graf', 'email' => 'eva@example.at']);
    User::factory()->trainer()->create(['name' => 'Tom Trainer', 'email' => 'tom@example.at']); // feste Adresse: eine zufällige könnte „graf“ enthalten

    $this->get('/de/admin/personen?q=graf')->assertOk()->assertSee('Eva Graf')->assertDontSee('Tom Trainer');
    $this->get('/de/admin/personen?rolle=trainer')->assertSee('Tom Trainer')->assertDontSee('Eva Graf');
});

it('zeigt ein Konto mit Teilnehmern und Buchungen', function () {
    $b = Booking::factory()->create();
    $u = $b->participant->user;

    $this->get("/de/admin/personen/{$u->id}")->assertOk()
        ->assertSee($u->email)->assertSee($b->participant->full_name)->assertSee($b->courseDate->course->title)
        ->assertSee(route('admin.bookings.show', $b));
});

it('legt ein Kundenkonto mit Kontoinhaber an', function () {
    $this->get('/de/admin/personen/neu?email=eva@example.at')->assertOk()->assertSee('eva@example.at');

    $this->post('/de/admin/personen', ['name' => 'Eva Graf', 'email' => 'EVA@example.at', 'phone' => '0660 1', 'role' => 'admin'])
        ->assertRedirect();

    $u = User::where('email', 'eva@example.at')->sole();
    expect([$u->role, $u->email_verified_at, $u->phone, $u->participants()->sole()->first_name])->toBe([Role::Kunde, null, '0660 1', 'Eva']);
});

it('prüft doppelte E-Mail-Adressen', function () {
    User::factory()->create(['email' => 'eva@example.at']);

    $this->post('/de/admin/personen', ['name' => 'Eva', 'email' => 'Eva@Example.at'])->assertSessionHasErrors('email');
});

it('bearbeitet Kontaktdaten, aber keine Rolle', function () {
    $u = User::factory()->create();

    $this->put("/de/admin/personen/{$u->id}", ['name' => 'Neu Name', 'email' => $u->email, 'city' => 'Wien', 'role' => 'admin'])->assertRedirect();

    expect([$u->refresh()->name, $u->city, $u->role])->toBe(['Neu Name', 'Wien', Role::Kunde]);
});

it('lässt Mitarbeiter keine Rollen ändern', function () {
    $u = User::factory()->create();

    $this->put("/de/admin/personen/{$u->id}/rolle", ['role' => 'admin'])->assertForbidden();
    expect($u->refresh()->role)->toBe(Role::Kunde);
});

it('lässt Admins Rollen ändern, aber nicht die eigene', function () {
    $admin = User::factory()->admin()->create();
    $u = User::factory()->create();
    $this->actingAs($admin);

    $this->put("/de/admin/personen/{$u->id}/rolle", ['role' => 'trainer'])->assertRedirect();
    expect($u->refresh()->role)->toBe(Role::Trainer);

    $this->put("/de/admin/personen/{$admin->id}/rolle", ['role' => 'kunde'])->assertSessionHasErrors(['role' => 'Die eigene Rolle kann nicht geändert werden.']);
    expect($admin->refresh()->role)->toBe(Role::Admin);
});

it('lässt nur Admins anonymisieren, nicht sich selbst und keine Mitarbeiter', function () {
    $kunde = User::factory()->create();
    Booking::factory()->for(Participant::factory()->for($kunde))->create();

    $this->post("/de/admin/personen/{$kunde->id}/anonymisieren")->assertForbidden();

    $admin = User::factory()->admin()->create();
    $mitarbeiter = User::factory()->mitarbeiter()->create();
    $this->actingAs($admin);

    $this->post("/de/admin/personen/{$admin->id}/anonymisieren")->assertSessionHasErrors('user');
    $this->post("/de/admin/personen/{$mitarbeiter->id}/anonymisieren")->assertSessionHasErrors(['user' => 'Erst die Rolle auf Kunde ändern.']);

    $this->post("/de/admin/personen/{$kunde->id}/anonymisieren")->assertRedirect(route('admin.persons.show', $kunde));
    expect($kunde->refresh()->isAnonymized())->toBeTrue();
    $this->get('/de/admin/personen')->assertSee('anonymisiert');
});

it('lässt Mitarbeiter keine Team-Konten bearbeiten', function () {
    $admin = User::factory()->admin()->create(['email' => 'chef@example.at']);

    $this->get("/de/admin/personen/{$admin->id}/bearbeiten")->assertForbidden();
    $this->put("/de/admin/personen/{$admin->id}", ['name' => 'X', 'email' => 'angreifer@example.at'])->assertForbidden();
    expect($admin->refresh()->email)->toBe('chef@example.at');

    $this->actingAs(User::factory()->admin()->create());
    $this->put("/de/admin/personen/{$admin->id}", ['name' => 'Chef', 'email' => 'chef@example.at'])->assertRedirect();
});
