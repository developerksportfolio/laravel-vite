<?php

use App\Enums\PostType;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;

it('blendet Beiträge in ausgeschalteten Sprachen überall aus', function () {
    $p = Post::factory()->create(['type' => PostType::News, 'title' => ['de' => 'Nur DE Nachricht'], 'locales' => ['de'], 'published_on' => today()]);

    $this->get('/en/news')->assertOk()->assertDontSee('Nur DE Nachricht');
    $this->get('/en')->assertOk()->assertDontSee('Nur DE Nachricht');
    $this->get('/de')->assertSee('Nur DE Nachricht');
    $this->get("/en/news/{$p->slug}")->assertNotFound();
    $this->get("/de/news/{$p->slug}")->assertOk();
});

it('blendet Events auf der Startseite und in der Liste aus', function () {
    Post::factory()->create(['type' => PostType::Event, 'title' => ['de' => 'Nur SQ Event'], 'locales' => ['de', 'sq'], 'published_on' => today()->addWeek()]);

    $this->get('/en/events')->assertDontSee('Nur SQ Event');
    $this->get('/en')->assertDontSee('Nur SQ Event');
    $this->get('/sq/ngjarjet')->assertSee('Nur SQ Event');
});

it('blendet Galerien und Gutschein-Vorlagen aus, Kauf eingeschlossen', function () {
    $g = Gallery::factory()->create(['title' => ['de' => 'Galerie DE SQ'], 'locales' => ['de', 'sq']]);
    $t = VoucherTemplate::factory()->create(['title' => ['de' => 'Vorlage nur DE'], 'locales' => ['de']]);

    $this->get('/en/gallery')->assertDontSee('Galerie DE SQ');
    $this->get("/en/gallery/{$g->slug}")->assertNotFound();
    $this->get("/sq/galeria/{$g->slug}")->assertOk();

    $this->get('/en/vouchers')->assertDontSee('Vorlage nur DE');
    $this->get("/en/vouchers/{$t->slug}")->assertNotFound();
    $this->actingAs(User::factory()->create())
        ->post("/en/vouchers/{$t->slug}", ['value_cents' => $t->values[0], 'terms' => '1'])->assertNotFound();
    $this->get("/de/gutscheine/{$t->slug}")->assertOk();
});

it('zeigt gekaufte Gutscheine trotz ausgeblendeter Vorlage', function () {
    $user = User::factory()->create(['locale' => 'en']);
    $t = VoucherTemplate::factory()->create(['title' => ['de' => 'Wellness-Gutschein'], 'locales' => ['de']]);
    Voucher::factory()->create(['voucher_template_id' => $t->id, 'buyer_id' => $user->id]);

    $this->actingAs($user)->get('/en/account/vouchers')->assertOk()->assertSee('Wellness-Gutschein');
});

it('blendet feste Seiten im Footer und per Adresse aus, Rechtsseiten nie', function () {
    Page::factory()->create(['slug' => 'partner', 'title' => ['de' => 'Partner'], 'locales' => ['de']]);
    Page::factory()->create(['slug' => 'agb', 'title' => ['de' => 'AGB'], 'locales' => ['de']]);

    $html = $this->get('/en')->assertOk()->getContent();
    expect($html)->not->toContain('/en/partners"')->toContain('/en/terms"');
    $this->get('/en/partners')->assertNotFound();
    $this->get('/de/partner')->assertOk();
    $this->get('/en/terms')->assertOk()->assertSee('AGB');
});

it('führt den Umschalter auf ausgeblendeten Inhalten zur Startseite und lässt hreflang weg', function () {
    $p = Post::factory()->create(['type' => PostType::News, 'title' => ['de' => 'DE und SQ'], 'locales' => ['de', 'sq'], 'published_on' => today()]);

    $html = $this->get("/de/news/{$p->slug}")->assertOk()->getContent();
    expect($html)->not->toContain('<link rel="alternate" hreflang="en"')
        ->toMatch('~hreflang="sq" href="[^"]*/sq/lajme/'.$p->slug.'"~')
        ->toMatch('~<a href="[^"]*/en" class="dropdown-item~');
});

it('zeigt Kurse immer, mit deutschem Rückfall', function () {
    $c = Course::factory()->create(['title' => ['de' => 'Nur deutscher Kurs']]);
    CourseDate::factory()->for($c)->create(['starts_on' => now()->addWeek()]);

    $this->get('/sq/kurset')->assertOk()->assertSee('Nur deutscher Kurs');
    $this->get("/sq/kurset/{$c->slug}")->assertOk()->assertSee('Nur deutscher Kurs');
});
