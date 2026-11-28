<?php

use App\Enums\PostType;
use App\Models\Category;
use App\Models\Course;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Post;
use App\Models\Sport;
use App\Models\User;

it('speichert Seiten in allen Sprachen, auch wenn der Admin Englisch nutzt', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    $this->put(pfad('en', '/admin/seiten/ueber-uns'), [
        'title' => ['de' => 'Über uns', 'en' => 'About us', 'sq' => ''],
        'body' => ['de' => '<p>DE</p>', 'en' => '<p>EN</p>', 'sq' => ''],
        'is_published' => 1, 'locales' => ['en'],
    ])->assertSessionHasNoErrors();

    $p = Page::findBySlug('ueber-uns');
    expect($p->getTranslations('title'))->toBe(['de' => 'Über uns', 'en' => 'About us'])
        ->and($p->visibleLocales())->toEqualCanonicalizing(['de', 'en']);
});

it('verlangt nur den deutschen Titel', function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->put('/de/admin/seiten/ueber-uns', ['title' => ['de' => '', 'en' => 'About'], 'is_published' => 1])->assertSessionHasErrors('title.de');
    $this->put('/de/admin/seiten/ueber-uns', ['title' => ['de' => 'Über uns', 'en' => ''], 'is_published' => 1])->assertSessionHasNoErrors();
});

it('legt Kurse mit Slug aus dem deutschen Titel an, auch im englischen Admin', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    $this->post(pfad('en', '/admin/kurse'), ['title' => ['de' => 'Kinderturnen', 'en' => 'Kids gym'], 'category_id' => Category::factory()->create()->id, 'is_published' => '0'])
        ->assertSessionHasNoErrors();

    $c = Course::sole();
    expect($c->slug)->toBe('kinderturnen')->and($c->getTranslations('title'))->toBe(['de' => 'Kinderturnen', 'en' => 'Kids gym']);
});

it('schreibt einfache Formularwerte (ohne Sprachen) nach Deutsch, auch im englischen Admin', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    $this->post(pfad('en', '/admin/sportarten'), ['name' => 'Schwimmen'])->assertSessionHasNoErrors();

    expect(Sport::sole()->getTranslations('name'))->toBe(['de' => 'Schwimmen']);
});

it('zeigt bei Rechtsseiten kein Sichtbarkeits-Häkchen', function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->get('/de/admin/seiten/agb')->assertOk()->assertDontSee('name="locales[]"', false);
    $this->get('/de/admin/seiten/partner')->assertOk()->assertSee('name="locales[]"', false);
});

it('kopiert Kurse mit allen Sprachen und hängt den Zusatz je Sprache an', function () {
    $this->actingAs(User::factory()->admin()->create());
    $c = Course::factory()->create(['title' => ['de' => 'Yoga', 'en' => 'Yoga EN']]);

    $this->post("/de/admin/kurse/{$c->id}/kopieren")->assertRedirect();

    expect(Course::whereKeyNot($c->id)->sole()->getTranslations('title'))->toBe(['de' => 'Yoga (Kopie)', 'en' => 'Yoga EN (copy)']);
});

it('zeigt im Formular Reiter DE EN SQ und vorhandene Übersetzungen', function () {
    $this->actingAs(User::factory()->admin()->create());
    $p = Post::factory()->create(['type' => PostType::News, 'title' => ['de' => 'News DE', 'en' => 'News EN']]);

    $this->get("/de/admin/beitraege/{$p->id}/bearbeiten")->assertOk()
        ->assertSee('name="title[de]"', false)->assertSee('name="title[en]"', false)->assertSee('name="title[sq]"', false)
        ->assertSee('value="News EN"', false)->assertSee('name="body[en]"', false);
});

it('zeigt in Listen Kennzeichen je Sprache', function () {
    $this->actingAs(User::factory()->admin()->create());
    Page::factory()->create(['slug' => 'partner', 'title' => ['de' => 'Partner', 'en' => 'Partners'], 'locales' => ['de', 'en']]);

    $html = $this->get('/de/admin/seiten')->assertOk()->getContent();
    expect($html)->toContain('data-locale-badge="en" data-state="translated"')
        ->toContain('data-locale-badge="sq" data-state="hidden"');
});

it('fällt nach Leeren einer Übersetzung wieder auf Deutsch zurück', function () {
    $this->actingAs(User::factory()->admin()->create());
    Page::factory()->create(['slug' => 'partner', 'title' => ['de' => 'Partner DE', 'en' => 'Partners EN']]);
    $this->put('/de/admin/seiten/partner', ['title' => ['de' => 'Partner DE', 'en' => '', 'sq' => ''], 'is_published' => 1])->assertSessionHasNoErrors();

    $this->get('/en/partners')->assertOk()->assertSee('Partner DE')->assertDontSee('Partners EN');
});

it('speichert Bildunterschriften je Sprache', function () {
    $this->actingAs(User::factory()->admin()->create());
    $g = Gallery::factory()->create();
    $item = $g->items()->create(['type' => 'video', 'url' => 'https://www.youtube.com/watch?v=abc', 'caption' => 'Alt', 'sort_order' => 1]);

    $this->put("/de/admin/galerien/{$g->id}/eintraege/{$item->id}", ['caption' => ['de' => 'Bild', 'en' => 'Picture', 'sq' => ''], 'sort_order' => 1])->assertRedirect();
    expect($item->fresh()->getTranslations('caption'))->toBe(['de' => 'Bild', 'en' => 'Picture']);
});

it('zeigt Bildunterschriften im Galerie-Formular je Sprache und überschreibt Deutsch nicht bei englischem Admin', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    $g = Gallery::factory()->create();
    $item = $g->items()->create(['type' => 'video', 'url' => 'https://www.youtube.com/watch?v=abc', 'caption' => ['de' => 'Bild', 'en' => 'Picture'], 'sort_order' => 1]);

    $html = $this->get(pfad('en', "/admin/galerien/{$g->id}/bearbeiten"))->assertOk()->getContent();
    expect($html)->toContain('name="caption[de]" value="Bild"')->toContain('name="caption[en]" value="Picture"')
        ->toContain('name="caption[sq]" value=""');

    // Genau das, was das Formular rendert, unverändert absenden (nur Reihenfolge geändert).
    $this->put(pfad('en', "/admin/galerien/{$g->id}/eintraege/{$item->id}"), ['caption' => ['de' => 'Bild', 'en' => 'Picture', 'sq' => ''], 'sort_order' => 2])->assertRedirect();
    expect($item->fresh()->getTranslations('caption'))->toBe(['de' => 'Bild', 'en' => 'Picture']);
});
