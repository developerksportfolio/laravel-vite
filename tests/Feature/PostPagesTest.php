<?php

use App\Enums\PostType;
use App\Models\Post;

it('listet News neueste zuerst mit Seitenumbruch', function () {
    foreach (range(1, 10) as $i) {
        Post::factory()->create(['type' => PostType::News, 'title' => "Meldung $i", 'published_on' => now()->subDays(20 - $i)]);
    }

    $this->get('/de/news')->assertOk()->assertSeeInOrder(['Meldung 10', 'Meldung 9'])->assertDontSee('Meldung 1<', false);
    $this->get('/de/news?page=2')->assertSee('Meldung 1<', false);
});

it('zeigt einen Beitrag und liefert 404 beim falschen Typ', function () {
    $news = Post::factory()->create(['type' => PostType::News, 'title' => 'Neue Kurse', 'body' => '<p>Jetzt <strong>anmelden</strong></p>']);

    $this->get("/de/news/{$news->slug}")->assertOk()->assertSee('Neue Kurse')->assertSee('<strong>anmelden</strong>', false);
    $this->get("/de/events/{$news->slug}")->assertNotFound();
    $this->get('/de/news/gibt-es-nicht')->assertNotFound();
});

it('trennt kommende und vergangene Events', function () {
    Post::factory()->create(['type' => PostType::Event, 'title' => 'Sommerfest', 'published_on' => now()->addMonth()]);
    Post::factory()->create(['type' => PostType::Event, 'title' => 'Schnuppertag', 'published_on' => now()->addWeek()]);
    Post::factory()->create(['type' => PostType::Event, 'title' => 'Winterfest', 'published_on' => now()->subMonth()]);

    $this->get('/de/events')->assertOk()->assertSeeInOrder(['Kommende Events', 'Schnuppertag', 'Sommerfest', 'Vergangene Events', 'Winterfest']);
});

it('zeigt Jobs und einen Leerzustand', function () {
    $this->get('/de/jobs')->assertOk()->assertSee('Aktuell keine offenen Stellen.');

    Post::factory()->create(['type' => PostType::Job, 'title' => 'Schwimmtrainer:in']);
    $this->get('/de/jobs')->assertSee('Schwimmtrainer:in');
});
