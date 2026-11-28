<?php

use App\Models\Page;

it('zeigt jede Inhaltsseite', function (string $slug) {
    Page::factory()->create(['slug' => $slug, 'title' => "Titel $slug", 'body' => '<p><strong>Inhalt</strong></p>']);

    $this->get("/de/$slug")->assertOk()->assertSee("Titel $slug")->assertSee('<strong>Inhalt</strong>', false);
})->with(['ueber-uns', 'agb', 'impressum', 'datenschutz', 'downloads', 'partner', 'links']);

it('liefert 404 für fehlende oder fremde Seiten', function () {
    $this->get('/de/impressum')->assertNotFound();

    Page::factory()->create(['slug' => 'geheim']);
    $this->get('/de/geheim')->assertNotFound();
});

it('verlinkt alle Inhaltsseiten im Footer', function () {
    $html = $this->get('/de/')->getContent();

    foreach (['ueber-uns', 'agb', 'impressum', 'datenschutz', 'downloads', 'partner', 'links'] as $slug) {
        expect($html)->toContain('href="'.url('/de/'.$slug).'"');
    }
});
