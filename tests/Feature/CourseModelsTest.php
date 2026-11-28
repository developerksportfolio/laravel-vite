<?php

use App\Models\Category;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Location;
use App\Models\Trainer;

it('bildet Kategorien als Baum ab', function () {
    $root = Category::factory()->create(['name' => 'Kinderschwimmen']);
    Category::factory()->create(['name' => 'Seepferdchen', 'parent_id' => $root->id, 'sort_order' => 2]);
    Category::factory()->create(['name' => 'Wassergewöhnung', 'parent_id' => $root->id, 'sort_order' => 1]);

    expect(Category::roots()->pluck('name')->all())->toBe(['Kinderschwimmen'])
        ->and($root->children->pluck('name')->all())->toBe(['Wassergewöhnung', 'Seepferdchen'])
        ->and($root->children->first()->slug)->toBe('wassergewoehnung');
});

it('setzt Kategorie auf null, wenn sie gelöscht wird', function () {
    $course = Course::factory()->create();
    $course->category->delete();

    expect($course->fresh()->category_id)->toBeNull();
});

it('löscht Termine mit ihrem Kurs', function () {
    $date = CourseDate::factory()->create();
    $date->course->delete();

    expect(CourseDate::count())->toBe(0);
});

it('zeigt nur kommende Termine', function () {
    CourseDate::factory()->create(['starts_on' => now()->subDay()]);
    CourseDate::factory()->create(['starts_on' => now()->toDateString()]);
    CourseDate::factory()->create(['starts_on' => now()->addWeek()]);

    expect(CourseDate::upcoming()->count())->toBe(2);
});

it('formatiert Adresse, Trainername und Wochentag', function () {
    $l = Location::factory()->create(['name' => 'Hallenbad West', 'street' => 'Hauptstraße 1', 'zip_code' => '6020', 'city' => 'Innsbruck']);
    $t = Trainer::factory()->create(['first_name' => 'Anna', 'last_name' => 'Huber']);
    $d = CourseDate::factory()->create(['weekday' => 3]);

    expect($l->address)->toBe('Hallenbad West, Hauptstraße 1, 6020 Innsbruck')
        ->and($t->full_name)->toBe('Anna Huber')
        ->and($d->weekday_name)->toBe('Mittwoch');
});
