<?php

use App\Enums\PostType;
use App\Models\Gallery;
use App\Models\Post;
use App\Models\VoucherTemplate;

it('zeigt Abschnittsüberschriften in gleicher Größe wie „Kommende Events“', function () {
    Post::factory()->create(['type' => PostType::News, 'published_on' => today()]);
    Post::factory()->create(['type' => PostType::Event, 'published_on' => today()->addWeek()]);
    Gallery::factory()->create();
    VoucherTemplate::factory()->create();

    $this->get('/de/events')->assertSee('<h2 class="h4 mb-3">Kommende Events</h2>', false);
    $this->get('/de/news')->assertSee('<h2 class="h4 mb-3">Aktuelle News</h2>', false);
    $this->get('/de/galerie')->assertSee('<h2 class="h4 mb-3">Alle Galerien</h2>', false);
    $this->get('/de/gutscheine')->assertSee('<h2 class="h4 mb-3">Gutschein auswählen</h2>', false);
    $this->get('/de')->assertSee('<h2 class="h4 mb-0">Beliebte Kurse</h2>', false);
    $this->get('/en/news')->assertSee('Latest news');
});
