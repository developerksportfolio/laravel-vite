<?php

use App\Models\Booking;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Location;
use App\Models\Page;
use App\Models\Participant;
use App\Models\Post;
use App\Models\Sport;
use App\Models\User;
use App\Notifications\WaitlistPromoted;
use App\Support\Locale;
use App\Support\TranslatedQuery;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

it('liefert Texte in der aktiven Sprache mit Rückfall auf Deutsch', function () {
    $c = Course::factory()->create(['title' => ['de' => 'Schwimmen', 'en' => 'Swimming']]);
    app()->setLocale('en');
    expect($c->fresh()->title)->toBe('Swimming');
    app()->setLocale('sq');
    expect($c->fresh()->title)->toBe('Schwimmen');
});

it('entfernt leere Übersetzungen, damit Deutsch greift', function () {
    $p = Page::factory()->create(['title' => ['de' => 'Über uns', 'en' => 'About']]);
    $p->update(['title' => ['de' => 'Über uns', 'en' => '']]);
    expect($p->fresh()->getTranslations('title'))->toBe(['de' => 'Über uns']);

    $p->update(['body' => ['de' => '<p>Text</p>', 'en' => '<p></p>']]);
    app()->setLocale('en');
    expect($p->fresh()->body)->toBe('<p>Text</p>');
});

it('bereinigt HTML in jeder Sprache', function () {
    $p = Post::factory()->create(['body' => ['de' => '<p>a</p>', 'en' => '<p>b</p><script>x</script>']]);
    expect($p->fresh()->getTranslation('body', 'en'))->toContain('<p>b</p>')->not->toContain('<script');
});

it('bildet den Slug immer aus dem deutschen Titel', function () {
    app()->setLocale('en');
    expect(Course::factory()->create(['title' => ['de' => 'Kinderturnen', 'en' => 'Kids gym']])->slug)->toBe('kinderturnen');
});

it('schreibt einfache Strings bei deutscher Sprache nach Deutsch', function () {
    $s = Sport::factory()->create(['name' => 'Schwimmen']);
    expect($s->fresh()->getTranslations('name'))->toBe(['de' => 'Schwimmen']);
});

it('übernimmt bestehende Texte bei der Migration nach Deutsch', function () {
    $migration = database_path('migrations/2026_11_24_900001_translate_content_columns.php');
    Artisan::call('migrate:rollback', ['--path' => $migration, '--realpath' => true]);
    DB::table('sports')->insert(['name' => 'Alt Ä', 'slug' => 'alt', 'sort_order' => 0, 'created_at' => now(), 'updated_at' => now()]);
    Artisan::call('migrate', ['--path' => $migration, '--realpath' => true]);

    expect(Sport::where('slug', 'alt')->sole()->getTranslations('name'))->toBe(['de' => 'Alt Ä']);
});

it('findet Kurse in jeder Sprache, auch mit Umlaut und ë, aber nicht über JSON-Schlüssel', function () {
    $kat = Category::factory()->create(['name' => 'Gesundheit']);
    $ort = Location::factory()->create(['name' => 'Halle', 'street' => 'Weg 1', 'city' => 'Linz', 'zip_code' => '4020']);
    foreach ([['de' => 'Rückenschule', 'sq' => 'Shkolla e shpinës'], ['de' => 'Yoga']] as $title) {
        $c = Course::factory()->for($kat)->create(['title' => $title, 'summary' => 'Kräftigen']);
        CourseDate::factory()->for($c)->create(['starts_on' => now()->addWeek(), 'location_id' => $ort->id]);
    }

    $this->get('/de/kurse?q=Rücken')->assertSee('Rückenschule')->assertDontSee('Yoga');
    $this->get('/de/kurse?q=shpinës')->assertSee('Rückenschule');
    $this->get('/sq/kurset?q=shpinës')->assertSee('Shkolla e shpinës');
    $this->get('/de/kurse?q=de')->assertDontSee('Yoga');
});

it('zeigt den Kurstitel in Mails in der Sprache des Empfängers', function () {
    $user = User::factory()->create(['locale' => 'sq']);
    $course = Course::factory()->create(['title' => ['de' => 'Schwimmkurs', 'sq' => 'Kurs noti']]);
    $booking = Booking::factory()->for(Participant::factory()->for($user))->for(CourseDate::factory()->for($course)->create(['starts_on' => now()->addWeek()]))->create();

    $sq = Locale::using('sq', fn () => (new WaitlistPromoted($booking))->toMail($user));
    $en = Locale::using('en', fn () => (new WaitlistPromoted($booking->fresh()))->toMail($user));
    expect($sq->subject)->toContain('Kurs noti')->and($en->subject)->toContain('Schwimmkurs');
});

it('sortiert nach dem Namen der aktiven Sprache mit Rückfall', function () {
    Sport::factory()->create(['name' => ['de' => 'Zumba', 'en' => 'Aerobics']]);
    Sport::factory()->create(['name' => ['de' => 'Ballett']]);

    app()->setLocale('en');
    expect(TranslatedQuery::orderBy(Sport::query(), 'name')->get()->map->name->all())->toBe(['Aerobics', 'Ballett']);
    app()->setLocale('de');
    expect(TranslatedQuery::orderBy(Sport::query(), 'name')->get()->map->name->all())->toBe(['Ballett', 'Zumba']);
});

it('sortiert übersetzte Namen wie bisher ohne Rücksicht auf Groß/Klein und mit Umlauten an der richtigen Stelle', function () {
    foreach (['Zumba', 'Öl-Massage', 'aqua', 'Ballett'] as $name) {
        Sport::factory()->create(['name' => $name]);
    }

    expect(TranslatedQuery::orderBy(Sport::query(), 'name')->get()->map->name->all())->toBe(['aqua', 'Ballett', 'Öl-Massage', 'Zumba']);
});
