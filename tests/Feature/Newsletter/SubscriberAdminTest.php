<?php

use App\Models\NewsletterSubscriber;
use App\Models\User;

beforeEach(fn () => $this->actingAs(User::factory()->mitarbeiter()->create()));

it('listet und filtert Abonnenten', function () {
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'ja@example.at']);
    NewsletterSubscriber::factory()->create(['email' => 'offen@example.at']);
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'weg@example.at', 'unsubscribed_at' => now()]);

    $this->get('/de/admin/newsletter/abonnenten')->assertOk()->assertSee('ja@example.at')->assertSee('offen@example.at');
    $this->get('/de/admin/newsletter/abonnenten?status=bestaetigt')->assertSee('ja@example.at')->assertDontSee('offen@example.at')->assertDontSee('weg@example.at');
    $this->get('/de/admin/newsletter/abonnenten?status=offen')->assertSee('offen@example.at')->assertDontSee('ja@example.at');
    $this->get('/de/admin/newsletter/abonnenten?status=abgemeldet')->assertSee('weg@example.at')->assertDontSee('ja@example.at');
    $this->get('/de/admin/newsletter/abonnenten?q=offen')->assertSee('offen@example.at')->assertDontSee('ja@example.at');
});

it('löscht Abonnenten', function () {
    $s = NewsletterSubscriber::factory()->confirmed()->create();
    $this->delete("/de/admin/newsletter/abonnenten/{$s->id}")->assertRedirect();
    expect($s->fresh())->toBeNull();
});

it('exportiert nur bestätigte Adressen mit Formel-Schutz', function () {
    NewsletterSubscriber::factory()->confirmed()->create(['email' => 'ja@example.at', 'name' => '=HYPERLINK("x")']);
    NewsletterSubscriber::factory()->create(['email' => 'offen@example.at']);

    $csv = $this->get('/de/admin/newsletter/abonnenten/export.csv')->assertOk()->streamedContent();
    expect($csv)->toContain('ja@example.at')->toContain("'=HYPERLINK")->not->toContain('offen@example.at');
});

it('sperrt Abonnenten für Kunden und Trainer', function () {
    $this->actingAs(User::factory()->create())->get('/de/admin/newsletter/abonnenten')->assertForbidden();
    $this->actingAs(User::factory()->trainer()->create())->get('/de/admin/newsletter/abonnenten')->assertForbidden();
});
