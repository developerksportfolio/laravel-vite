<?php

use App\Models\Booking;
use App\Models\Category;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\User;

beforeEach(fn () => $this->actingAs(User::factory()->mitarbeiter()->create()));

it('legt einen Kurs als Entwurf an', function () {
    $cat = Category::factory()->create();

    $this->post('/de/admin/kurse', ['title' => 'Yoga Basics', 'category_id' => $cat->id, 'description' => '<p>Atmen</p>', 'age_min' => 16, 'is_published' => '0'])
        ->assertRedirect();

    $c = Course::sole();
    expect([$c->slug, $c->age_min, $c->is_published])->toBe(['yoga-basics', 16, false]);
});

it('prüft die Altersgrenzen', function () {
    $this->post('/de/admin/kurse', ['title' => 'X', 'age_min' => 10, 'age_max' => 5])->assertSessionHasErrors('age_max');
});

it('kopiert einen Kurs als Entwurf ohne Termine', function () {
    $c = Course::factory()->create(['title' => 'Aqua-Fitness']);
    CourseDate::factory()->for($c)->create();

    $this->post("/de/admin/kurse/{$c->id}/kopieren")->assertRedirect();

    $copy = Course::where('title->de', 'Aqua-Fitness (Kopie)')->sole();
    expect($copy->is_published)->toBeFalse()->and($copy->dates()->count())->toBe(0)->and($copy->slug)->not->toBe($c->slug);
});

it('verhindert das Löschen von Kursen mit Buchungen', function () {
    $b = Booking::factory()->create();
    $this->delete("/de/admin/kurse/{$b->courseDate->course_id}")->assertSessionHasErrors();

    $c = Course::factory()->create();
    CourseDate::factory()->for($c)->create();
    $this->delete("/de/admin/kurse/{$c->id}")->assertRedirect(route('admin.courses.index'));

    expect(CourseDate::where('course_id', $c->id)->count())->toBe(0);
});

it('listet Kurse durchsuchbar mit Status', function () {
    Course::factory()->create(['title' => 'Yoga Basics', 'is_published' => false]);
    Course::factory()->create(['title' => 'Aqua-Fitness']);

    $this->get('/de/admin/kurse?q=yoga')->assertOk()->assertSee('Yoga Basics')->assertSee('Entwurf')->assertDontSee('Aqua-Fitness');
});
