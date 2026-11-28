<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('akzeptiert ein altes md5-Passwort einmalig und stellt auf bcrypt um', function () {
    $user = User::factory()->create(['email' => 'alt@example.com', 'password' => 'zufall-'.str_repeat('x', 30)]);
    $user->forceFill(['legacy_password' => md5('altes-Passwort')])->save();

    $this->post('/de/login', ['email' => 'alt@example.com', 'password' => 'altes-Passwort'])->assertRedirect('/de/konto');

    $user->refresh();
    expect($user->legacy_password)->toBeNull()
        ->and(Hash::check('altes-Passwort', $user->password))->toBeTrue();
});

it('lehnt falsches Passwort trotz Altpasswort ab', function () {
    $user = User::factory()->create(['email' => 'alt@example.com']);
    $user->forceFill(['legacy_password' => md5('altes-Passwort')])->save();

    $this->post('/de/login', ['email' => 'alt@example.com', 'password' => 'falsch'])->assertSessionHasErrors('email');

    expect($user->fresh()->legacy_password)->not->toBeNull();
});

it('lässt normale Nutzer unverändert anmelden', function () {
    User::factory()->create(['email' => 'neu@example.com', 'password' => 'geheim-Passwort-123']);

    $this->post('/de/login', ['email' => 'NEU@example.com', 'password' => 'geheim-Passwort-123'])->assertRedirect('/de/konto');
});

it('entwertet das Altpasswort beim Zurücksetzen des Passworts', function () {
    $user = User::factory()->create(['email' => 'alt@example.com']);
    $user->forceFill(['legacy_password' => md5('altes-Passwort')])->save();

    app(ResetUserPassword::class)->reset($user, [
        'password' => 'neues-Passwort-123',
        'password_confirmation' => 'neues-Passwort-123',
    ]);

    expect($user->fresh()->legacy_password)->toBeNull();
    $this->post('/de/login', ['email' => 'alt@example.com', 'password' => 'altes-Passwort'])->assertSessionHasErrors('email');
});
