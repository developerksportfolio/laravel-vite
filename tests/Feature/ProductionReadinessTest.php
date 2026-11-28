<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;

it('legt den ersten Admin an und schickt einen Passwort-Link', function () {
    Notification::fake();

    $this->artisan('user:admin', ['email' => 'Chef@Example.at', 'name' => 'Chefin Huber'])
        ->expectsOutputToContain('Link zum Passwort-Setzen an chef@example.at geschickt.')
        ->doesntExpectOutputToContain('Passwort:')
        ->assertSuccessful();

    $u = User::where('email', 'chef@example.at')->sole();
    expect([$u->name, $u->role, $u->email_verified_at !== null, $u->participants()->count()])->toBe(['Chefin Huber', Role::Admin, true, 1]);
    Notification::assertSentTo($u, ResetPassword::class);
});

it('macht ein bestehendes Konto zum Admin ohne Duplikat', function () {
    Notification::fake();
    $u = User::factory()->create(['email' => 'kunde@example.at']);
    $count = User::count();

    $this->artisan('user:admin', ['email' => 'kunde@example.at'])
        ->expectsOutputToContain('kunde@example.at ist jetzt Administrator.')->assertSuccessful();

    expect([$u->refresh()->role, User::count()])->toBe([Role::Admin, $count]);
});

it('lehnt ungültige E-Mails ab', function () {
    $this->artisan('user:admin', ['email' => 'keine-mail'])
        ->expectsOutputToContain('Bitte eine gültige E-Mail-Adresse angeben.')->assertFailed();
    expect(User::count())->toBe(0);
});

it('setzt Sicherheits-Header', function () {
    $this->get('/de/')->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

it('dokumentiert die Live-Werte in .env.example', function () {
    expect(file_get_contents(base_path('.env.example')))
        ->toContain('QUEUE_CONNECTION=database')->toContain('APP_DEBUG=false')->toContain('SESSION_SECURE_COOKIE=true');
});

it('macht ein unbestätigtes Konto zum Admin, der den Admin auch erreicht', function () {
    Notification::fake();
    $u = User::factory()->unverified()->create(['email' => 'neu@example.at']);

    $this->artisan('user:admin', ['email' => 'neu@example.at'])->assertSuccessful();

    expect($u->refresh()->email_verified_at)->not->toBeNull();
    $this->actingAs($u)->get('/de/admin')->assertOk();
});

it('gibt die Queue-Sperre nach kurzer Zeit frei', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains((string) $e->command, 'queue:work'));

    expect($event)->not->toBeNull()->and($event->withoutOverlapping)->toBeTrue()->and($event->expiresAt)->toBe(2);
});
