<?php

use App\Models\Gallery;

it('listet Galerien mit Cover und Anzahl', function () {
    $g = Gallery::factory()->create(['title' => 'Sommerfest']);
    $g->items()->createMany([
        ['type' => 'photo', 'path' => 'demo/b.svg', 'sort_order' => 2],
        ['type' => 'photo', 'path' => 'demo/a.svg', 'sort_order' => 1],
    ]);

    $this->get('/de/galerie')->assertOk()->assertSee('Sommerfest')->assertSee('/storage/demo/a.svg', false)->assertSee('2 Einträge');
});

it('zeigt Fotos und Videos ohne Einbettung', function () {
    $g = Gallery::factory()->create();
    $g->items()->createMany([
        ['type' => 'photo', 'path' => 'demo/a.svg', 'caption' => 'Start'],
        ['type' => 'video', 'url' => 'https://www.example.test/video', 'caption' => 'Rückblick'],
        ['type' => 'video', 'url' => 'javascript:alert(1)', 'caption' => 'Böse'],
    ]);

    $this->get("/de/galerie/{$g->slug}")->assertOk()
        ->assertSee('/storage/demo/a.svg', false)
        ->assertSee('href="https://www.example.test/video"', false)
        ->assertSee('rel="noopener noreferrer"', false)
        ->assertDontSee('<iframe', false)
        ->assertDontSee('javascript:alert', false);
});

it('zeigt einen Leerzustand ohne Galerien', function () {
    $this->get('/de/galerie')->assertOk()->assertSee('Noch keine Galerien');
});
