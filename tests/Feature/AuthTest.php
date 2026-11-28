<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

it('registriert neue Nutzer als Kunde und verlangt E-Mail-Bestätigung', function () {
    Notification::fake();

    $this->post('/de/register', [
        'name' => 'Jürgen Öztürk',
        'email' => ' Max@Example.com ',
        'password' => 'geheim-Passwort-123',
        'password_confirmation' => 'geheim-Passwort-123',
    ])->assertRedirect();

    $user = User::sole();
    expect($user->role)->toBe(Role::Kunde)
        ->and($user->email)->toBe('max@example.com')
        ->and($user->name)->toBe('Jürgen Öztürk')
        ->and($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('übernimmt keine Rolle aus dem Registrierungsformular', function () {
    $this->post('/de/register', [
        'name' => 'Eva Frech',
        'email' => 'eva@example.com',
        'role' => 'admin',
        'password' => 'geheim-Passwort-123',
        'password_confirmation' => 'geheim-Passwort-123',
    ]);

    expect(User::sole()->role)->toBe(Role::Kunde);
});

it('zeigt Umlaute im Namen korrekt an', function () {
    $user = User::factory()->create(['name' => 'Jürgen Öztürk']);

    $this->actingAs($user)->get('/de/konto')->assertOk()->assertSee('Jürgen Öztürk');
});

it('meldet unabhängig von Groß-/Kleinschreibung an', function () {
    User::factory()->create(['email' => 'max@example.com', 'password' => 'geheim-Passwort-123']);

    $this->post('/de/login', ['email' => 'MAX@example.com', 'password' => 'geheim-Passwort-123'])
        ->assertRedirect('/de/konto');
    $this->assertAuthenticated();
});

it('lehnt falsches Passwort ab', function () {
    User::factory()->create(['email' => 'max@example.com']);

    $this->post('/de/login', ['email' => 'max@example.com', 'password' => 'falsch'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('drosselt nach 5 Fehlversuchen', function () {
    User::factory()->create(['email' => 'max@example.com']);

    foreach (range(1, 5) as $_) {
        $this->post('/de/login', ['email' => 'max@example.com', 'password' => 'falsch']);
    }

    $this->post('/de/login', ['email' => 'max@example.com', 'password' => 'falsch'])->assertStatus(429);
});

it('leitet unbestätigte Kunden von /konto zur Bestätigungsseite', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get('/de/konto')
        ->assertRedirect(route('verification.notice'));
});

it('verschickt Passwort-zurücksetzen-Mail', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/de/forgot-password', ['email' => $user->email])->assertSessionHas('status');
    Notification::assertSentTo($user, ResetPassword::class);
});

it('rendert alle Auth-Seiten auf Deutsch', function (string $uri, string $text) {
    $this->get($uri)->assertOk()->assertSee($text);
})->with([
    ['/de/login', 'Anmelden'],
    ['/de/register', 'Registrieren'],
    ['/de/forgot-password', 'Passwort vergessen'],
]);

it('zeigt nach erneutem Senden des Bestätigungslinks nur deutschen Text', function () {
    Notification::fake();

    $this->actingAs(User::factory()->unverified()->create())
        ->followingRedirects()
        ->from(route('verification.notice'))
        ->post(route('verification.send'))
        ->assertOk()
        ->assertSee('neuen Bestätigungslink')
        ->assertDontSee('verification-link-sent');
});

it('drosselt Registrierungen von derselben IP', function () {
    Notification::fake();

    foreach (range(1, 5) as $i) {
        $this->post('/de/register', [
            'name' => "Person $i",
            'email' => "person$i@example.com",
            'password' => 'geheim-Passwort-123',
            'password_confirmation' => 'geheim-Passwort-123',
        ]);
        auth()->logout();
    }

    $this->post('/de/register', [
        'name' => 'Person 6',
        'email' => 'person6@example.com',
        'password' => 'geheim-Passwort-123',
        'password_confirmation' => 'geheim-Passwort-123',
    ])->assertStatus(429);
});
