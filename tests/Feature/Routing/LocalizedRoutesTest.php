<?php

use App\Models\Course;
use App\Models\Page;
use App\Models\User;
use App\Support\Locale;

it('liefert Seiten unter allen drei Sprachen mit übersetzten Pfaden', function () {
    Course::factory()->create(['slug' => 'kinderturnen']);
    $this->get('/de/kurse')->assertOk()->assertSee('<html lang="de"', false);
    $this->get('/en/courses')->assertOk()->assertSee('<html lang="en"', false);
    $this->get('/sq/kurset/kinderturnen')->assertOk()->assertSee('<html lang="sq"', false);
    $this->get('/en/kurse')->assertNotFound();
});

it('baut route() in der aktiven Sprache', function () {
    app()->setLocale('en');
    expect(route('courses.index', absolute: false))->toBe('/en/courses')
        ->and(route('pages.show', 'ueber-uns', false))->toBe('/en/about-us')
        ->and(route('admin.courses.edit', 5, false))->toBe('/en/admin/courses/5/edit')
        ->and(route('home', absolute: false))->toBe('/en');
    app()->setLocale('sq');
    expect(route('account.participants.create', absolute: false))->toBe('/sq/llogaria/pjesemarresit/i-ri');
});

it('zeigt feste Seiten unter übersetztem Slug', function () {
    Page::factory()->create(['slug' => 'ueber-uns', 'title' => 'Über uns Titel', 'is_published' => true]);
    $this->get('/en/about-us')->assertOk()->assertSee('Über uns Titel');
    $this->get('/de/ueber-uns')->assertOk()->assertSee('Über uns Titel');
    $this->get('/en/ueber-uns')->assertNotFound();
});

it('leitet alte Adressen mit 302 und Query in die ermittelte Sprache weiter', function () {
    $this->get('/kurse')->assertStatus(302)->assertRedirect('/de/kurse');
    $this->actingAs(User::factory()->admin()->create(['locale' => null]))
        ->withHeader('Accept-Language', 'en')->get('/admin/buchungen?status=waitlist&page=2')
        ->assertStatus(302)->assertRedirect('/en/admin/bookings?status=waitlist&page=2');
});

it('leitet die Startseite weiter und kennt Unbekanntes nicht', function () {
    $this->get('/')->assertStatus(302)->assertRedirect('/de');
    $this->get('/gibtsnicht')->assertNotFound();
    // In Produktion greift vorher der CSRF-Schutz (419 „Seite abgelaufen“) – Tests überspringen ihn.
    $this->post('/kurse')->assertNotFound();
    $this->get('/en/gibtsnicht')->assertNotFound()->assertSee('<html lang="en"', false);
});

it('übersetzt Inhalts-Slugs nicht, auch wenn sie wie ein Pfadwort heißen', function () {
    Course::factory()->create(['slug' => 'neu']);
    $this->withHeader('Accept-Language', 'en')->get('/kurse/neu')->assertRedirect('/en/courses/neu');
    $this->get('/en/courses/neu')->assertOk();
});

it('markiert die aktive Navigation weiter', function () {
    $html = $this->get('/en/courses')->assertOk()->getContent();
    expect($html)->toMatch('~class="nav-link\s+active\s*"\s+href="[^"]*/en/courses"~');
});

it('lässt sich cachen (keine doppelten Namen)', function () {
    app('router')->getRoutes()->toSymfonyRouteCollection();
    expect(app('router')->getRoutes()->getByName('en.courses.index'))->not->toBeNull();
});

it('hat in jeder Sprache gleich viele Routen und keinen Pfad doppelt', function () {
    $perLocale = [];
    foreach (app('router')->getRoutes()->getRoutes() as $route) {
        $first = explode('/', $route->uri())[0];
        if (Locale::isSupported($first)) {
            $perLocale[$first][] = implode('|', $route->methods()).' '.$route->uri();
        }
    }
    expect(array_keys($perLocale))->toEqualCanonicalizing(Locale::SUPPORTED);
    foreach ($perLocale as $locale => $routes) {
        expect(count($routes))->toBe(count($perLocale['de']), $locale)
            ->and(count(array_unique($routes)))->toBe(count($routes), $locale);
    }
});

it('hängt Routen-Standardwerte (type) nicht an Umschalter, hreflang und Weiterleitungen', function () {
    $this->get('/news')->assertRedirect('/de/news');
    $html = $this->get('/de/news')->assertOk()->getContent();
    expect($html)->not->toContain('type=news')
        ->toMatch('~hreflang="en" href="[^"]*/en/news"~')
        ->toMatch('~hreflang="sq" href="[^"]*/sq/lajme"~');
});
