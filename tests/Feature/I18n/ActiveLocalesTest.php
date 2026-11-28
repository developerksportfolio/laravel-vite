<?php

use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Support\Locale;
use App\Support\Settings;

function nurSprachen(array $locales): void
{
    app(Settings::class)->set('active_locales', $locales);
}

it('bietet standardmäßig alle Sprachen an', function () {
    expect(Locale::active())->toBe(['de', 'en', 'sq']);
});

it('leitet inaktive Sprachen in der Adresse auf Deutsch weiter, mit Query', function () {
    nurSprachen(['de']);
    $this->get('/en/courses?page=2')->assertStatus(302)->assertRedirect('/de/kurse?page=2');
    $this->get('/de/kurse?lang=en')->assertOk()->assertSee('<html lang="de"', false);
});

it('nimmt bei inaktiver Browser-, Cookie- oder Kontosprache Deutsch, ohne das Konto zu ändern', function () {
    nurSprachen(['de']);
    $this->withHeader('Accept-Language', 'en')->get('/')->assertRedirect('/de');
    $this->withUnencryptedCookie('locale', 'sq')->get('/')->assertRedirect('/de');

    $u = User::factory()->create(['locale' => 'sq']);
    $this->actingAs($u)->get('/konto')->assertRedirect('/de/konto');
    $this->get('/de/konto')->assertOk();
    expect($u->refresh()->locale)->toBe('sq');
});

it('zeigt im Umschalter und in hreflang nur aktive Sprachen', function () {
    nurSprachen(['de', 'sq']);
    $html = $this->get('/de/kurse')->assertOk()->getContent();
    expect($html)->toContain('/sq/kurset"')->not->toContain('/en/courses"');
});

it('lässt den Admin-Bereich in allen Sprachen', function () {
    nurSprachen(['de']);
    $admin = User::factory()->admin()->create(['locale' => 'en']);
    $this->actingAs($admin)->get('/en/admin')->assertOk()->assertSee('<html lang="en"', false)->assertSee('/sq/admin"', false);
    $this->get('/en/courses')->assertRedirect('/de/kurse');
    expect($admin->refresh()->locale)->toBe('en');
});

it('verarbeitet POST auf inaktive Sprache auf Deutsch', function () {
    nurSprachen(['de']);
    $this->post('/en/newsletter', ['email' => 'x@example.at', 'consent' => '1'])->assertRedirect();
    expect(NewsletterSubscriber::sole()->locale)->toBe('de');
});

it('bietet im Profil nur aktive Sprachen an, Mitarbeitenden alle', function () {
    nurSprachen(['de']);
    $u = User::factory()->create();
    $this->actingAs($u)->get('/de/konto/profil')->assertOk()->assertDontSee('value="en"', false);
    $this->put('/de/konto/profil', ['name' => $u->name, 'email' => $u->email, 'locale' => 'en'])->assertSessionHasErrors('locale');

    $this->actingAs(User::factory()->admin()->create())->get('/de/konto/profil')->assertSee('value="en"', false);
});

it('speichert die aktiven Sprachen in den Einstellungen, Deutsch immer', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->put('/de/admin/einstellungen', ['site_name' => 'Kursplatz', 'accent_color' => '#0e7490', 'active_locales' => ['sq']])
        ->assertSessionHasNoErrors();
    expect(Locale::active())->toBe(['de', 'sq']);

    $this->get('/de/admin/einstellungen')->assertSee('name="active_locales[]" value="sq"', false);
});

it('lässt Mitarbeitenden nach dem Login ihre Sprache, auch wenn sie für die Website abgeschaltet ist', function () {
    nurSprachen(['de']);
    $admin = User::factory()->admin()->create(['locale' => 'en']);

    $this->post('/de/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/en/admin');
    expect($admin->refresh()->locale)->toBe('en');
    $this->get('/de/kurse')->assertSee('/en/admin"', false);
    expect($admin->refresh()->locale)->toBe('en');
});

it('bringt Kunden nach dem Wiedereinschalten in ihre Sprache zurück', function () {
    $kunde = User::factory()->create(['locale' => 'en']);
    nurSprachen(['de']);
    // Während EN aus ist, wird ein vorhandenes EN-Cookie nicht durch Deutsch ersetzt.
    $this->withUnencryptedCookie('locale', 'en')->get('/de/kurse')->assertCookieMissing('locale');

    nurSprachen(['de', 'en']);
    $this->post('/de/login', ['email' => $kunde->email, 'password' => 'password'])->assertRedirect('/en/account');
    expect($kunde->refresh()->locale)->toBe('en');
});

it('behält Meldungen nach einem alten Formular in abgeschalteter Sprache', function () {
    nurSprachen(['de']);
    $this->followingRedirects()->from('/en/newsletter')->post('/en/newsletter', ['email' => 'kein-email'])
        ->assertOk()->assertSee('<html lang="de"', false)->assertSee('is-invalid', false);
});

it('überschreibt eine abgeschaltete Kontosprache nicht beim Speichern des Profils', function () {
    nurSprachen(['de']);
    $u = User::factory()->create(['locale' => 'en']);

    $this->actingAs($u)->get('/de/konto/profil')->assertOk()->assertDontSee('name="locale"', false);
    $this->put('/de/konto/profil', ['name' => 'Neuer Name', 'email' => $u->email])->assertSessionHasNoErrors();
    expect($u->refresh()->locale)->toBe('en');
});
