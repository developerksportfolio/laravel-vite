<?php

use App\Enums\PostType;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Post;
use App\Support\Settings;
use Illuminate\Support\Facades\Vite;

it('zeigt die Startseite im neuen Design', function () {
    $this->get('/de/')
        ->assertOk()
        ->assertSee('Finde deinen Kurs.', false)
        ->assertSee('Buche in 1 Minute.', false)
        ->assertSee('name="q"', false)
        ->assertSee(route('courses.index'), false)
        ->assertSee(route('events.index'), false)
        ->assertSee(route('news.index'), false)
        ->assertSee(route('login'), false);
});

it('setzt das Theme vor dem Laden des Stylesheets', function () {
    // Vite-Dev-Server simulieren, damit @vite echte <link rel="stylesheet">-Tags ausgibt.
    $hotFile = tempnam(sys_get_temp_dir(), 'vite-hot');
    file_put_contents($hotFile, 'http://localhost:5173');
    $this->withVite();
    Vite::useHotFile($hotFile);

    $html = $this->get('/de/')->getContent();
    unlink($hotFile);

    $themeScript = strpos($html, 'data-bs-theme');
    $stylesheet = strpos($html, 'rel="stylesheet"');

    expect($html)->toContain('<html lang="de"')
        ->and($themeScript)->toBeInt()
        ->and($stylesheet)->toBeInt()
        ->and($themeScript)->toBeLessThan($stylesheet);
});

it('zeigt kommende Kurse mit Platzstatus', function () {
    $c = Course::factory()->create(['title' => 'Aqua-Fitness']);
    CourseDate::factory()->for($c)->create(['starts_on' => now()->addDays(3), 'capacity' => 8]);

    $this->get('/de/')->assertSee('Beliebte Kurse')->assertSee('Aqua-Fitness')->assertSee('8 Plätze frei');
});

it('zeigt einen Hinweis ohne Kurse', function () {
    $this->get('/de/')->assertSee('Bald findest du hier unsere Kurse.');
});

it('zeigt die neuesten News und nur kommende Events', function () {
    Post::factory()->create(['type' => PostType::News, 'title' => 'Neue Kurse im Frühjahr', 'published_on' => now()->subDay()]);
    Post::factory()->create(['type' => PostType::Event, 'title' => 'Sommerfest', 'published_on' => now()->addMonth()]);
    Post::factory()->create(['type' => PostType::Event, 'title' => 'Altes Fest', 'published_on' => now()->subMonth()]);

    $this->get('/de/')->assertSee('Neue Kurse im Frühjahr')->assertSee('Sommerfest')->assertDontSee('Altes Fest');
});

it('nutzt Titel und Text aus den Einstellungen', function () {
    app(Settings::class)->set('home_title', 'Komm ins Wasser.');
    app(Settings::class)->set('home_text', '<p>Kurse für <strong>alle</strong></p>');

    $this->get('/de/')->assertSee('Komm ins Wasser.')->assertSee('<strong>alle</strong>', false);
});

it('bereinigt den Startseitentext aus den Einstellungen', function () {
    app(Settings::class)->set('home_text', '<p>Hallo <strong>Welt</strong></p><script>alert(1)</script><img src=x onerror=alert(2)>');

    $this->get('/de/')->assertSee('<strong>Welt</strong>', false)
        ->assertDontSee('<script>alert(1)', false)->assertDontSee('onerror', false);
});
