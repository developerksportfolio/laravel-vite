<?php

use App\Enums\PostType;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Post;

it('vergibt eindeutige Slugs je Beitragstyp', function () {
    $a = Post::factory()->create(['type' => PostType::News, 'title' => 'Sommerfest 2027']);
    $b = Post::factory()->create(['type' => PostType::News, 'title' => 'Sommerfest 2027']);
    $c = Post::factory()->create(['type' => PostType::Event, 'title' => 'Sommerfest 2027']);

    expect([$a->slug, $b->slug, $c->slug])->toBe(['sommerfest-2027', 'sommerfest-2027-2', 'sommerfest-2027']);
});

it('sortiert Beiträge eines Typs neueste zuerst', function () {
    Post::factory()->create(['type' => PostType::News, 'published_on' => '2027-01-01', 'title' => 'Alt']);
    Post::factory()->create(['type' => PostType::News, 'published_on' => '2027-03-01', 'title' => 'Neu']);
    Post::factory()->create(['type' => PostType::Event, 'published_on' => '2027-05-01', 'title' => 'Event']);

    expect(Post::ofType(PostType::News)->latestFirst()->pluck('title')->all())->toBe(['Neu', 'Alt']);
});

it('findet Seiten per Slug und bereinigt ihr HTML', function () {
    Page::factory()->create(['slug' => 'impressum', 'body' => '<p>Ok</p><script>x</script>']);

    expect(Page::findBySlug('impressum')->body)->toBe('<p>Ok</p>')
        ->and(Page::findBySlug('gibt-es-nicht'))->toBeNull();
});

it('liefert Galerie-Einträge in Reihenfolge', function () {
    $g = Gallery::factory()->create();
    $g->items()->createMany([
        ['type' => 'photo', 'path' => 'b.jpg', 'sort_order' => 2],
        ['type' => 'photo', 'path' => 'a.jpg', 'sort_order' => 1],
    ]);

    expect($g->items()->pluck('path')->all())->toBe(['a.jpg', 'b.jpg']);
});
