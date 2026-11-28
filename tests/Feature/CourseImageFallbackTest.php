<?php

use App\Models\Category;
use App\Models\Course;
use App\Models\CourseDate;
use Illuminate\Support\Facades\DB;

it('nimmt eigenes Bild, sonst Kategorie-, sonst Elternkategorie-Bild', function () {
    $parent = Category::factory()->create(['image_path' => 'kategorien/eltern.jpg']);
    $child = Category::factory()->create(['parent_id' => $parent->id, 'image_path' => null]);

    expect(Course::factory()->for($child)->create(['image_path' => 'kurse/eigen.jpg'])->coverImagePath())->toBe('kurse/eigen.jpg')
        ->and(Course::factory()->for($child)->create(['image_path' => null])->coverImagePath())->toBe('kategorien/eltern.jpg');

    $child->update(['image_path' => 'kategorien/kind.jpg']);
    expect(Course::factory()->for($child->fresh())->create(['image_path' => null])->coverImagePath())->toBe('kategorien/kind.jpg')
        ->and(Course::factory()->create(['category_id' => null, 'image_path' => null])->coverImagePath())->toBeNull();
});

it('zeigt das Kategoriebild auf Karte und Kursseite', function () {
    $cat = Category::factory()->create(['image_path' => 'kategorien/schwimmen.jpg']);
    $course = Course::factory()->for($cat)->create(['image_path' => null]);
    CourseDate::factory()->for($course)->create(['starts_on' => now()->addWeek()]);

    $this->get('/de')->assertSee('kategorien/schwimmen.jpg', false);
    $this->get('/de/kurse')->assertSee('kategorien/schwimmen.jpg', false);
    $this->get("/de/kurse/{$course->slug}")->assertSee('kategorien/schwimmen.jpg', false);
});

it('lädt Kategoriebilder in der Kursliste ohne Abfrage pro Kurs', function () {
    $parent = Category::factory()->create(['image_path' => 'kategorien/eltern.jpg']);
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/de/kurse')->assertOk();

        return collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from `categories`'))->count();
    };
    $kurs = function () use ($parent): void {
        $c = Course::factory()->for(Category::factory()->create(['parent_id' => $parent->id]))->create(['image_path' => null]);
        CourseDate::factory()->for($c)->create(['starts_on' => now()->addWeek()]);
    };

    $kurs();
    $mitEinem = $count();
    foreach (range(1, 5) as $i) {
        $kurs();
    }

    expect($count())->toBe($mitEinem);
});
