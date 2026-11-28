<?php

use App\Enums\PostType;
use App\Models\Course;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;

it('versteckt Entwürfe und geplante Beiträge öffentlich', function () {
    Post::factory()->create(['type' => PostType::News, 'title' => 'Sichtbar']);
    Post::factory()->create(['type' => PostType::News, 'title' => 'Entwurf', 'is_published' => false]);
    Post::factory()->create(['type' => PostType::News, 'title' => 'Geplant', 'publish_at' => now()->addDay()]);
    Post::factory()->create(['type' => PostType::News, 'title' => 'Fällig', 'publish_at' => now()->subMinute()]);

    foreach (['/de', '/de/news'] as $url) {
        $this->get($url)->assertSee('Sichtbar')->assertSee('Fällig')->assertDontSee('Entwurf')->assertDontSee('Geplant');
    }
});

it('liefert 404 für unveröffentlichte Detailseiten', function () {
    $post = Post::factory()->create(['type' => PostType::News, 'is_published' => false]);
    Page::factory()->create(['slug' => 'impressum', 'is_published' => false]);
    $gallery = Gallery::factory()->create(['is_published' => false]);
    $course = Course::factory()->create(['is_published' => false]);

    $this->get("/de/news/{$post->slug}")->assertNotFound();
    $this->get('/de/impressum')->assertNotFound();
    $this->get("/de/galerie/{$gallery->slug}")->assertNotFound();
    $this->get("/de/kurse/{$course->slug}")->assertNotFound();
    $this->get('/de/galerie')->assertDontSee($gallery->title);
});

it('zeigt Mitarbeitern eine Vorschau mit Hinweis', function () {
    $staff = User::factory()->mitarbeiter()->create();
    $post = Post::factory()->create(['type' => PostType::News, 'title' => 'Bald', 'publish_at' => now()->addWeek()]);
    Page::factory()->create(['slug' => 'agb', 'is_published' => false]);

    $this->actingAs($staff)->get("/de/news/{$post->slug}")->assertOk()->assertSee('Geplant ab');
    $this->actingAs($staff)->get('/de/agb')->assertOk()->assertSee('Entwurf – nur für Mitarbeiter sichtbar.');
    $this->actingAs(User::factory()->create())->get('/de/agb')->assertNotFound();
});

it('lässt bestehende Inhalte veröffentlicht', function () {
    expect(Page::factory()->create()->is_published)->toBeTrue()
        ->and(Post::factory()->create()->isVisible())->toBeTrue();
});
