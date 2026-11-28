<?php

use App\Models\Page;
use App\Models\User;

beforeEach(fn () => $this->actingAs(User::factory()->mitarbeiter()->create()));

it('listet alle Inhaltsseiten und legt fehlende beim Bearbeiten an', function () {
    $this->get('/de/admin/seiten')->assertOk()->assertSee('Impressum')->assertSee('Datenschutz');
    $this->get('/de/admin/seiten/impressum')->assertOk();

    expect(Page::findBySlug('impressum'))->not->toBeNull();
});

it('speichert Titel, bereinigten Text und Status', function () {
    $this->put('/de/admin/seiten/agb', ['title' => 'AGB', 'body' => '<p>Fair <strong>bleiben</strong></p><script>alert(1)</script><img src=x onerror=alert(2)>', 'is_published' => '0'])
        ->assertRedirect(route('admin.pages.index'));

    $page = Page::findBySlug('agb');
    expect($page->body)->toContain('<strong>bleiben</strong>')->not->toContain('script')->not->toContain('onerror')
        ->and($page->is_published)->toBeFalse();
});

it('kennt nur die festen Seiten', function () {
    $this->get('/de/admin/seiten/geheim')->assertNotFound();
});
