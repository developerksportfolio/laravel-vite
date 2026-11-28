<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => $this->user = User::factory()->create(['name' => 'Eva Berger', 'email' => 'eva@example.com', 'password' => 'altes-Passwort-123']));

it('zeigt das Profilformular', function () {
    $this->actingAs($this->user)->get('/de/konto/profil')->assertOk()->assertSee('Eva Berger')->assertSee('Passwort ändern');
});

it('speichert Name, Telefon und Adresse und synchronisiert den Kontoinhaber', function () {
    $this->actingAs($this->user)->put('/de/konto/profil', ['name' => 'Eva Maria Berger', 'email' => 'eva@example.com', 'phone' => '+43 1 234', 'street' => 'Hauptstraße 1', 'zip_code' => '6020', 'city' => 'Innsbruck'])
        ->assertRedirect(route('account.profile.edit'));

    $u = $this->user->fresh();
    expect([$u->name, $u->phone, $u->city])->toBe(['Eva Maria Berger', '+43 1 234', 'Innsbruck'])
        ->and($u->accountHolder()->first_name)->toBe('Eva Maria');
});

it('verlangt nach E-Mail-Änderung eine neue Bestätigung', function () {
    Notification::fake();

    $this->actingAs($this->user)->put('/de/konto/profil', ['name' => 'Eva Berger', 'email' => ' Neu@Example.com ', 'current_password' => 'altes-Passwort-123']);

    $u = $this->user->fresh();
    expect($u->email)->toBe('neu@example.com')->and($u->email_verified_at)->toBeNull();
    Notification::assertSentTo($u, VerifyEmail::class);
});

it('verhindert doppelte E-Mail-Adressen', function () {
    User::factory()->create(['email' => 'belegt@example.com']);

    $this->actingAs($this->user)->put('/de/konto/profil', ['name' => 'Eva', 'email' => 'Belegt@example.com'])->assertSessionHasErrors('email');
});

it('ändert das Passwort nur mit dem aktuellen Passwort und entwertet Altpasswörter', function () {
    $this->user->forceFill(['legacy_password' => md5('ganz-alt')])->save();

    $this->actingAs($this->user)->put('/de/konto/passwort', ['current_password' => 'falsch', 'password' => 'Neues-Passwort-456', 'password_confirmation' => 'Neues-Passwort-456'])
        ->assertSessionHasErrors('current_password');
    $this->actingAs($this->user)->put('/de/konto/passwort', ['current_password' => 'altes-Passwort-123', 'password' => 'Neues-Passwort-456', 'password_confirmation' => 'Neues-Passwort-456'])
        ->assertSessionHasNoErrors();

    $u = $this->user->fresh();
    expect(Hash::check('Neues-Passwort-456', $u->password))->toBeTrue()->and($u->legacy_password)->toBeNull();
});

it('meldet andere Sitzungen nach einer Passwortänderung ab', function () {
    $this->post('/de/login', ['email' => 'eva@example.com', 'password' => 'altes-Passwort-123']);
    $this->get('/de/konto')->assertOk();

    // Passwort wird auf einem anderen Gerät geändert
    $this->user->forceFill(['password' => 'Anderes-Passwort-789'])->save();
    $this->app['auth']->forgetGuards(); // neuer Request = frisch geladener Nutzer

    $this->get('/de/konto')->assertRedirect(route('login'));
});

it('lässt nach einer E-Mail-Änderung das Profil weiter erreichen', function () {
    $this->user->forceFill(['email_verified_at' => null])->save();

    $this->actingAs($this->user)->get('/de/konto/profil')->assertOk();
});

it('verlangt für eine E-Mail-Änderung das aktuelle Passwort', function () {
    $this->actingAs($this->user)->put('/de/konto/profil', ['name' => 'Eva Berger', 'email' => 'neu@example.com'])
        ->assertSessionHasErrors('current_password');
    expect($this->user->fresh()->email)->toBe('eva@example.com');

    $this->actingAs($this->user)->put('/de/konto/profil', ['name' => 'Eva Berger', 'email' => 'neu@example.com', 'current_password' => 'altes-Passwort-123'])
        ->assertSessionHasNoErrors();
    expect($this->user->fresh()->email)->toBe('neu@example.com');
});
