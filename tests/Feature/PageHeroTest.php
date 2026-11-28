<?php

use App\Models\Gallery;
use App\Models\Page;
use App\Support\Settings;

it('zeigt auf allen Unterseiten das Hintergrundbild der Startseite', function () {
    app(Settings::class)->set('home_hero_image', 'branding/hero.jpg');
    Page::factory()->create(['slug' => 'ueber-uns', 'is_published' => true]);
    $g = Gallery::factory()->create();

    foreach (['/de/kurse', '/de/events', '/de/news', '/de/galerie', "/de/galerie/{$g->slug}", '/de/gutscheine', '/de/ueber-uns'] as $url) {
        $this->get($url)->assertOk()
            ->assertSee('hero--media', false)
            ->assertSee('--hero-image: url(', false)
            ->assertSee('branding/hero.jpg', false)
            ->assertDontSee('<video', false);
    }
});

it('lässt den Seitenkopf ohne Hintergrundbild wie bisher', function () {
    $this->get('/de/kurse')->assertOk()->assertDontSee('hero--media', false);
    $this->get('/de/gutscheine')->assertOk()->assertSee('<h1', false)->assertDontSee('hero--media', false);
});
