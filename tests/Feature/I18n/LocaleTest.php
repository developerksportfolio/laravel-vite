<?php

use App\Enums\BookingStatus;
use App\Models\Page;
use App\Models\User;

it('nutzt standardmäßig Deutsch', function () {
    $this->get('/')->assertRedirect('/de');
    $this->get('/de')->assertSee('<html lang="de"', false);
});

it('übernimmt die Browsersprache beim ersten Besuch', function () {
    $this->withHeader('Accept-Language', 'sq-AL,sq;q=0.9,en;q=0.8')->get('/')->assertRedirect('/sq');
});

it('fällt bei unbekannter Browsersprache auf Deutsch zurück', function () {
    $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')->get('/')->assertRedirect('/de');
});

it('nimmt die Sprache aus der Adresse und merkt sie sich in der Sitzung', function () {
    $this->get('/en/courses')->assertSee('<html lang="en"', false);
    $this->get('/')->assertRedirect('/en');
    $this->get('/kurse')->assertRedirect('/en/courses');
});

it('setzt die Sprache auf alten Adressen auch per ?lang', function () {
    $this->get('/?lang=sq')->assertRedirect('/sq');
    $this->get('/kurse')->assertRedirect('/sq/kurset');
});

it('lehnt unbekannte Sprachen ab', function () {
    $this->get('/?lang=fr')->assertRedirect('/de');
    $this->get('/fr/kurse')->assertNotFound();
});

it('speichert die Sprache der Adresse im Konto und nutzt sie für Adressen ohne Sprache', function () {
    $u = User::factory()->create(['locale' => 'de']);
    $this->actingAs($u)->get('/sq/llogaria')->assertOk();
    expect($u->refresh()->locale)->toBe('sq');

    $this->flushSession();
    $this->actingAs($u->fresh())->get('/konto')->assertRedirect('/sq/llogaria');
});

it('übernimmt die Sprache bei der Registrierung', function () {
    $this->get('/en/register')->assertOk();
    $this->post('/en/register', ['name' => 'Eva Graf', 'email' => 'eva@example.at', 'password' => 'Sicher-Passwort-2026!', 'password_confirmation' => 'Sicher-Passwort-2026!']);

    expect(User::where('email', 'eva@example.at')->value('locale'))->toBe('en');
});

it('nutzt die Kontosprache für Mails, ohne Wahl Deutsch', function () {
    expect(User::factory()->create(['locale' => 'sq'])->preferredLocale())->toBe('sq')
        ->and(User::factory()->create()->preferredLocale())->toBe('de');
});

it('zeigt den Umschalter öffentlich und im Admin', function () {
    $this->get('/de/kurse')->assertSee('/en/courses"', false)->assertSee('/sq/kurset"', false);
    $this->actingAs(User::factory()->admin()->create())->get('/de/admin')->assertSee('/en/admin"', false);
});

it('übersetzt Enum-Bezeichnungen', function () {
    app()->setLocale('en');
    expect(BookingStatus::Waitlist->label())->toBe('Waiting list');
    app()->setLocale('de');
    expect(BookingStatus::Waitlist->label())->toBe('Warteliste');
});

it('lässt die Sprache im Profil wählen', function () {
    $u = User::factory()->create();

    $this->actingAs($u)->put('/de/konto/profil', ['name' => $u->name, 'email' => $u->email, 'locale' => 'en'])->assertSessionHasNoErrors();
    expect($u->refresh()->locale)->toBe('en');

    $this->put('/de/konto/profil', ['name' => $u->name, 'email' => $u->email, 'locale' => 'fr'])->assertSessionHasErrors('locale');
});

it('zeigt 404-Seiten in der Sprache der Adresse – auch für unbekannte Adressen und fehlende Datensätze', function () {
    $this->get('/en/gibt-es-nicht')->assertNotFound()->assertSee('Page not found')->assertSee('<html lang="en"', false);
    $this->get('/sq/kurset/gibt-es-nicht')->assertNotFound()->assertSee('Faqja nuk u gjet');
});

it('merkt sich die Wahl von Gästen auch im Cookie', function () {
    $this->get('/en/courses')->assertCookie('locale', 'en', false);

    $this->flushSession();
    $this->withUnencryptedCookie('locale', 'en')->get('/gibt-es-nicht')->assertNotFound()->assertSee('Page not found');
    $this->withUnencryptedCookie('locale', 'fr')->get('/login')->assertRedirect('/de/login');
});

it('hält das Sprach-Cookie mit der Kontosprache abgestimmt', function () {
    $this->actingAs(User::factory()->create(['locale' => 'sq']))->get('/kurse')->assertCookie('locale', 'sq', false)->assertRedirect('/sq/kurset');
});

it('verlinkt im Umschalter dieselbe Seite in der anderen Sprache, mit Filter', function () {
    $html = $this->actingAs(User::factory()->admin()->create())->get('/de/admin/buchungen?status=waitlist')->assertOk()->getContent();
    expect($html)->toContain('/en/admin/bookings?status=waitlist"')->toContain('/sq/admin/rezervimet?status=waitlist"');
});

it('übersetzt im Umschalter auch feste Seiten-Slugs', function () {
    Page::factory()->create(['slug' => 'ueber-uns', 'is_published' => true]);
    $this->get('/en/about-us')->assertSee('/sq/rreth-nesh"', false)->assertSee('/de/ueber-uns"', false);
});

it('leitet ?lang auf dieselbe Seite in der Sprache weiter', function () {
    $this->get('/de/kurse?lang=en&page=2')->assertStatus(302)->assertRedirect('/en/courses?page=2');
    $this->get('/de/kurse?lang=fr')->assertOk();
});

it('bleibt nach einem Validierungsfehler in der Sprache der Adresse', function () {
    $this->from('/en/newsletter')->post('/en/newsletter', [])->assertRedirect('/en/newsletter');
    $this->get('/en/newsletter')->assertSee('<html lang="en"', false);
});

it('setzt hreflang auf öffentlichen Seiten', function () {
    Page::factory()->create(['slug' => 'ueber-uns', 'is_published' => true]);
    $html = $this->get('/de/ueber-uns')->assertOk()->getContent();
    expect($html)->toMatch('~<link rel="alternate" hreflang="en" href="[^"]*/en/about-us">~')
        ->toMatch('~<link rel="alternate" hreflang="sq" href="[^"]*/sq/rreth-nesh">~')
        ->toMatch('~<link rel="alternate" hreflang="x-default" href="[^"]*/de/ueber-uns">~');
});

it('kennt den alten Umschalter-POST nicht mehr', function () {
    $this->post('/de/sprache', ['locale' => 'en'])->assertNotFound();
    $this->post('/sprache', ['locale' => 'en'])->assertNotFound();
});
