<?php

use App\Enums\PostType;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Models\VoucherTemplate;

/** Brotkrumen stehen zwischen Seitenkopf und Inhalt (nicht im Seitenkopf), beginnen mit Home und enden mit der Seite. */
function brotkrumen(string $html): string
{
    $afterHero = substr($html, (int) strpos($html, '</section>', (int) strpos($html, 'class="hero')));
    preg_match('~<ol class="breadcrumb[^"]*">(.*?)</ol>~s', $afterHero, $m);
    preg_match_all('~<li[^>]*>(.*?)</li>~s', $m[1] ?? '', $items);

    return implode(' / ', array_map(fn ($i) => trim(html_entity_decode(strip_tags($i))), $items[1]));
}

it('zeigt unter dem Seitenkopf überall Home / … / Seite', function () {
    Page::factory()->create(['slug' => 'ueber-uns', 'title' => ['de' => 'Über uns'], 'is_published' => true]);
    $news = Post::factory()->create(['type' => PostType::News, 'title' => ['de' => 'Neu'], 'published_on' => today()]);
    $g = Gallery::factory()->create(['title' => ['de' => 'Fest']]);
    $t = VoucherTemplate::factory()->create(['title' => ['de' => 'Gutschein X']]);
    $course = Course::factory()->for(Category::factory()->create(['name' => ['de' => 'Kinderschwimmen']]))->create(['title' => ['de' => 'Seepferdchen']]);
    $date = CourseDate::factory()->for($course)->create(['starts_on' => now()->addWeek()]);

    $erwartet = [
        '/de/ueber-uns' => 'Home / Über uns',
        '/de/kurse' => 'Home / Kurse',
        "/de/kurse/{$course->slug}" => 'Home / Kurse / Kinderschwimmen / Seepferdchen',
        '/de/news' => 'Home / News',
        "/de/news/{$news->slug}" => 'Home / News / Neu',
        '/de/events' => 'Home / Events',
        '/de/galerie' => 'Home / Galerie',
        "/de/galerie/{$g->slug}" => 'Home / Galerie / Fest',
        '/de/gutscheine' => 'Home / Gutscheine',
        "/de/gutscheine/{$t->slug}" => 'Home / Gutscheine / Gutschein X',
    ];
    foreach ($erwartet as $url => $pfad) {
        expect(brotkrumen($this->get($url)->assertOk()->getContent()))->toBe($pfad, $url);
    }

    $html = $this->actingAs(User::factory()->create())->get("/de/buchen/{$date->id}")->getContent();
    expect(brotkrumen($html))->toBe('Home / Kurse / Seepferdchen / Termin buchen');
});

it('zeigt auf der Startseite keine Brotkrumen', function () {
    $this->get('/de')->assertDontSee('class="breadcrumb', false);
});
