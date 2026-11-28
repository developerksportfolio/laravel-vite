<?php

use App\Enums\PostType;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Models\VoucherTemplate;

require_once dirname(__DIR__, 2).'/Support/adminPages.php';

function ohneRohesJson(string $html, string $url): void
{
    expect($html)->not->toContain('{"de"', $url)->not->toContain('{&quot;de&quot;', $url)->not->toContain('"de":', $url);
}

it('zeigt im Admin nirgends rohes JSON', function () {
    $this->actingAs(User::factory()->admin()->create(['locale' => 'en']));
    Course::factory()->create(['title' => ['de' => 'Kurs DE', 'en' => 'Course EN']]);
    VoucherTemplate::factory()->create(['title' => ['de' => 'Vorlage', 'en' => 'Template']]);

    foreach ([...adminSeitenTeil1(), ...adminSeitenTeil2()] as $url) {
        ohneRohesJson($this->get(pfad('en', $url))->assertOk()->getContent(), $url);
    }
    ohneRohesJson($this->get(pfad('en', '/admin/buchungen/export.csv'))->streamedContent(), 'csv');
});

it('zeigt öffentlich nirgends rohes JSON', function () {
    $c = Course::factory()->create(['title' => ['de' => 'Kurs DE', 'en' => 'Course EN']]);
    CourseDate::factory()->for($c)->create(['starts_on' => now()->addWeek(), 'info' => ['de' => 'Info', 'en' => 'Info EN']]);
    $p = Post::factory()->create(['type' => PostType::News, 'title' => ['de' => 'News DE', 'en' => 'News EN']]);
    $g = Gallery::factory()->create(['title' => ['de' => 'Galerie', 'en' => 'Gallery']]);
    $t = VoucherTemplate::factory()->create(['title' => ['de' => 'Vorlage', 'en' => 'Template']]);
    Page::factory()->create(['slug' => 'ueber-uns', 'title' => ['de' => 'Über uns', 'en' => 'About us']]);

    foreach (['/', '/kurse', "/kurse/{$c->slug}", '/news', "/news/{$p->slug}", '/galerie', "/galerie/{$g->slug}", '/gutscheine', "/gutscheine/{$t->slug}", '/ueber-uns'] as $url) {
        foreach (['de', 'en'] as $locale) {
            ohneRohesJson($this->get(pfad($locale, $url))->assertOk()->getContent(), $locale.$url);
        }
    }
});
