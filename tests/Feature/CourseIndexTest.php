<?php

use App\Models\Category;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Location;
use App\Models\Sport;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;

function kursMitTermin(array $course = [], array $date = []): Course
{
    $c = Course::factory()->create($course);
    CourseDate::factory()->for($c)->create(array_merge(['starts_on' => now()->addWeek()], $date));

    return $c;
}

it('listet nur veröffentlichte Kurse mit kommenden Terminen', function () {
    kursMitTermin(['title' => 'Aqua-Fitness']);
    kursMitTermin(['title' => 'Geheimkurs', 'is_published' => false]);
    kursMitTermin(['title' => 'Vorbei'], ['starts_on' => now()->subDay()]);
    Course::factory()->create(['title' => 'Ohne Termin']);

    $this->get('/de/kurse')->assertOk()->assertSee('Aqua-Fitness')
        ->assertDontSee('Geheimkurs')->assertDontSee('Vorbei')->assertDontSee('Ohne Termin');
});

it('zeigt Platzstatus, Preis und nächsten Termin auf der Karte', function () {
    kursMitTermin(['title' => 'Yoga Basics'], ['capacity' => 10, 'price_cents' => 8900, 'starts_on' => now()->next('Monday'), 'time_from' => '18:30']);

    $this->get('/de/kurse')->assertSee('Yoga Basics')->assertSee('10 Plätze frei')
        ->assertSee("€\u{00A0}89,00", false)->assertSee('18:30');
});

it('sucht in Titel, Kategorie und Ort', function () {
    $loc = Location::factory()->create(['city' => 'Salzburg']);
    // Feste Orte für die anderen Kurse – zufällige Orte könnten sonst „Salzburg“ enthalten.
    $wien = Location::factory()->create(['name' => 'Halle Wien', 'street' => 'Ring 1', 'city' => 'Wien']);
    kursMitTermin(['title' => 'Kraultechnik'], ['location_id' => $wien->id]);
    kursMitTermin(['title' => 'Pilates', 'category_id' => Category::factory()->create(['name' => 'Gesundheit'])->id], ['location_id' => $wien->id]);
    kursMitTermin(['title' => 'Seepferdchen'], ['location_id' => $loc->id]);

    $this->get('/de/kurse?q=kraul')->assertSee('Kraultechnik')->assertDontSee('Pilates');
    $this->get('/de/kurse?q=gesundheit')->assertSee('Pilates')->assertDontSee('Kraultechnik');
    $this->get('/de/kurse?q=salzburg')->assertSee('Seepferdchen')->assertDontSee('Pilates');
});

it('filtert nach Sportart, Kategorie inkl. Unterkategorien, Ort und Alter', function () {
    $swim = Sport::factory()->create(['name' => 'Schwimmen']);
    $root = Category::factory()->create(['name' => 'Schwimmkurse', 'sport_id' => $swim->id]);
    $kids = Category::factory()->create(['name' => 'Kinderschwimmen', 'parent_id' => $root->id, 'sport_id' => $swim->id]);
    $loc = Location::factory()->create();
    kursMitTermin(['title' => 'Seepferdchen', 'category_id' => $kids->id, 'age_min' => 5, 'age_max' => 7], ['location_id' => $loc->id]);
    kursMitTermin(['title' => 'Yoga Basics', 'age_min' => 16]);

    $this->get('/de/kurse?sport=schwimmen')->assertSee('Seepferdchen')->assertDontSee('Yoga Basics');
    $this->get('/de/kurse?kategorie=schwimmkurse')->assertSee('Seepferdchen')->assertDontSee('Yoga Basics');
    $this->get("/de/kurse?ort={$loc->id}")->assertSee('Seepferdchen')->assertDontSee('Yoga Basics');
    $this->get('/de/kurse?alter=6')->assertSee('Seepferdchen')->assertDontSee('Yoga Basics');
    $this->get('/de/kurse?alter=30')->assertSee('Yoga Basics')->assertDontSee('Seepferdchen');
});

it('verkraftet unsinnige Filterwerte', function (string $query) {
    kursMitTermin(['title' => 'Aqua-Fitness']);

    $this->get('/de/kurse?'.$query)->assertOk();
})->with(['alter=abc', 'alter=-5', 'ort=x', 'sport=gibts-nicht', 'kategorie[]=1', 'q='.urlencode("%_'\\")]);

it('behandelt % und _ in der Suche wörtlich', function () {
    kursMitTermin(['title' => 'Aqua-Fitness']);

    $this->get('/de/kurse?q=%25')->assertSee('Keine Kurse gefunden');
});

it('zeigt einen Hinweis ohne Treffer', function () {
    $this->get('/de/kurse?q=xyz')->assertOk()->assertSee('Keine Kurse gefunden');
});

it('lädt die Kursliste mit konstanter Zahl an Abfragen', function () {
    kursMitTermin();
    $this->get('/de/kurse'); // Einstellungs-Cache aufwärmen
    DB::enableQueryLog();
    $this->get('/de/kurse');
    $few = count(DB::getQueryLog());

    foreach (range(1, 10) as $_) {
        kursMitTermin();
    }
    DB::flushQueryLog();
    $this->get('/de/kurse');

    expect(count(DB::getQueryLog()))->toBe($few);
});

it('liest die Einstellungen pro Seitenaufruf nur einmal, auch mit Datenbank-Cache', function () {
    config(['cache.default' => 'database']);
    foreach (range(1, 8) as $_) {
        kursMitTermin();
    }

    $this->get('/de/kurse'); // Cache füllen (einmaliges Schreiben)
    app()->forgetInstance(Settings::class); // neuer Request = neue Instanz
    DB::enableQueryLog();
    $this->get('/de/kurse')->assertOk();
    $cacheQueries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], '`cache`'))->count();

    expect($cacheQueries)->toBeLessThanOrEqual(1);
});
