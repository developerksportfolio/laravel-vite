<?php

use App\Enums\PostType;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Page;
use App\Models\Participant;
use App\Models\Post;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    createLegacyTables();
    seedLegacyFixture();
    $this->photos = base_path('tests/Fixtures/legacy-photos');
});

it('importiert Seiten mit reparierten Umlauten', function () {
    $this->artisan('legacy:import', ['--photos' => $this->photos])->assertSuccessful();

    expect(Page::findBySlug('ueber-uns')->title)->toBe('Über Uns')
        ->and(Page::findBySlug('ueber-uns')->body)->toContain('Über uns')
        ->and(Page::findBySlug('datenschutz'))->not->toBeNull()
        ->and(Page::count())->toBe(7);
});

it('importiert Einstellungen ohne Präfixe', function () {
    $this->artisan('legacy:import', ['--photos' => $this->photos]);
    $s = app(Settings::class);

    expect($s->get('contact_phone'))->toBe('+43/ (0) 1234567')
        ->and($s->get('contact_email'))->toBe('info@example.test')
        ->and($s->get('site_name'))->toBe('Schwimmschule Alt')
        ->and($s->get('logo_path'))->toBe('legacy/home/logo.png');
    Storage::disk('public')->assertExists('legacy/home/logo.png');
});

it('importiert Beiträge, kopiert vorhandene Bilder und meldet fehlende', function () {
    $this->artisan('legacy:import', ['--photos' => $this->photos])
        ->expectsOutputToContain('Bild fehlt: news/2_2021-06-09.png')
        ->assertSuccessful();

    $news = Post::ofType(PostType::News)->orderBy('id')->get();
    expect($news)->toHaveCount(2)
        ->and($news[0]->image_path)->toBe('legacy/news/1_2021-06-09.png')
        ->and($news[1]->image_path)->toBeNull()
        ->and(Post::ofType(PostType::Event)->count())->toBe(1)
        ->and(Post::ofType(PostType::Job)->count())->toBe(1);
});

it('bildet Menüs als Kategorien ab und ordnet den Kurs zu', function () {
    $this->artisan('legacy:import', ['--photos' => $this->photos]);

    $child = Category::where('name->de', 'Anfänger')->sole();
    expect($child->parent->name)->toBe('Menu 7')
        ->and($child->parent->sport->name)->toBe('Schwimmen')
        ->and(Course::where('title->de', 'Anfänger')->sole()->category_id)->toBe($child->id);
});

it('importiert gültige Termine und überspringt ungültige mit Grund', function () {
    $this->artisan('legacy:import', ['--photos' => $this->photos])
        ->expectsOutputToContain('ungültiges Startdatum');

    $date = CourseDate::sole();
    expect($date->starts_on->toDateString())->toBe('2027-03-01')
        ->and($date->weekday)->toBe(1)
        ->and($date->time_from)->toStartWith('16:00')
        ->and($date->time_to)->toStartWith('17:00')
        ->and($date->price_cents)->toBe(8900)
        ->and([$date->capacity, $date->waitlist_capacity])->toBe([10, 3])
        ->and($date->is_bookable_online)->toBeTrue()
        ->and($date->location->city)->toBe('Innsbruck')
        ->and($date->trainer_id)->toBeNull();
});

it('importiert Nutzer mit Altpasswort und Teilnehmer', function () {
    $this->artisan('legacy:import', ['--photos' => $this->photos]);

    $admin = User::where('role', Role::Admin->value)->sole();
    $kunde = User::where('role', Role::Kunde->value)->sole();
    expect($admin->email)->toBe('admin@example.test')
        ->and($admin->legacy_password)->toBe(md5('admin-alt'))
        ->and($admin->hasVerifiedEmail())->toBeTrue()
        ->and($kunde->participants->pluck('first_name')->sort()->values()->all())->toBe(['Lena', 'Maria'])
        ->and($kunde->participants->firstWhere('first_name', 'Lena')->birth_date->toDateString())->toBe('2019-05-04');
});

it('ist wiederholbar ohne Duplikate', function () {
    $this->artisan('legacy:import', ['--photos' => $this->photos]);
    $counts = fn () => [Page::count(), Post::count(), Category::count(), Course::count(), CourseDate::count(), User::count(), Participant::count()];
    $first = $counts();

    $this->artisan('legacy:import', ['--photos' => $this->photos])->assertSuccessful();

    expect($counts())->toBe($first);
});

it('schreibt bei --dry-run nichts', function () {
    $this->artisan('legacy:import', ['--photos' => $this->photos, '--dry-run' => true])->assertSuccessful();

    expect(Page::count() + Post::count() + User::count())->toBe(0)
        ->and(app(Settings::class)->get('site_name'))->toBe('Kursplatz');
    Storage::disk('public')->assertMissing('legacy/home/logo.png');
});

it('meldet leere Alttabellen ohne Fehler', function () {
    $this->artisan('legacy:import', ['--photos' => $this->photos])
        ->expectsOutputToContain('aq_trainer: keine Daten')
        ->assertSuccessful();
});

it('lässt Bilder eines früheren Imports bei --dry-run unangetastet', function () {
    $this->artisan('legacy:import', ['--photos' => $this->photos]);
    $this->artisan('legacy:import', ['--photos' => $this->photos, '--dry-run' => true])->assertSuccessful();

    Storage::disk('public')->assertExists('legacy/home/logo.png');
    Storage::disk('public')->assertExists('legacy/news/1_2021-06-09.png');
});

it('stellt bei erneutem Import kein altes Passwort wieder her', function () {
    $this->artisan('legacy:import', ['--photos' => $this->photos]);
    $admin = User::where('email', 'admin@example.test')->sole();
    $admin->forceFill(['legacy_password' => null, 'password' => 'neues-Passwort-123'])->save();

    $this->artisan('legacy:import', ['--photos' => $this->photos]);

    expect($admin->fresh()->legacy_password)->toBeNull();
});

it('kopiert keine Dateien außerhalb des Bildordners', function () {
    DB::connection('legacy')->table('aq_news')->where('id', 1)->update(['img' => '../home/logo.png']);

    $this->artisan('legacy:import', ['--photos' => $this->photos])
        ->expectsOutputToContain('ungültiger Dateiname')
        ->assertSuccessful();

    expect(Post::ofType(PostType::News)->orderBy('id')->first()->image_path)->toBeNull();
    Storage::disk('public')->assertMissing('legacy/home.png');
    expect(collect(Storage::disk('public')->allFiles())->filter(fn ($f) => ! str_starts_with($f, 'legacy/'))->all())->toBe([]);
});

it('überspringt Bilder, wenn kein Bildordner angegeben ist', function () {
    $this->artisan('legacy:import')
        ->expectsOutputToContain('Bilder: übersprungen (kein --photos angegeben)')
        ->assertSuccessful();

    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('behält importierte Bilder beim erneuten Import ohne --photos', function () {
    $this->artisan('legacy:import', ['--photos' => $this->photos])->assertSuccessful();
    $before = Post::ofType(PostType::News)->orderBy('id')->pluck('image_path')->all();
    expect($before[0])->toBe('legacy/news/1_2021-06-09.png');

    $this->artisan('legacy:import')->assertSuccessful();

    expect(Post::ofType(PostType::News)->orderBy('id')->pluck('image_path')->all())->toBe($before);
});
