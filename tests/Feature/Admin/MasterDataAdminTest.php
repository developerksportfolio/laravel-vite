<?php

use App\Models\Category;
use App\Models\CourseDate;
use App\Models\Location;
use App\Models\Sport;
use App\Models\Trainer;
use App\Models\User;

beforeEach(fn () => $this->actingAs(User::factory()->mitarbeiter()->create()));

it('verwaltet Sportarten mit eindeutigem Namen', function () {
    $this->post('/de/admin/sportarten', ['name' => 'Schwimmen', 'sort_order' => 1])->assertRedirect(route('admin.sports.index'));
    $this->post('/de/admin/sportarten', ['name' => 'Schwimmen'])->assertSessionHasErrors('name.de');

    expect(Sport::sole()->slug)->toBe('schwimmen');
});

it('legt Unterkategorien nur unter Wurzeln an', function () {
    $root = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $root->id]);

    $this->post('/de/admin/kategorien', ['name' => 'Enkel', 'parent_id' => $child->id])->assertSessionHasErrors('parent_id');
    $this->post('/de/admin/kategorien', ['name' => 'Kind 2', 'parent_id' => $root->id])->assertSessionHasNoErrors();
    $this->put("/de/admin/kategorien/{$root->id}", ['name' => $root->name, 'parent_id' => $root->id])->assertSessionHasErrors('parent_id');
});

it('verhindert das Löschen von Kategorien mit Unterkategorien', function () {
    $root = Category::factory()->create();
    Category::factory()->create(['parent_id' => $root->id]);

    $this->delete("/de/admin/kategorien/{$root->id}")->assertSessionHasErrors();

    expect($root->fresh())->not->toBeNull();
});

it('verwaltet Orte und löscht nur Orte ohne Termine', function () {
    $this->post('/de/admin/orte', ['name' => 'Hallenbad West', 'street' => 'Hauptstraße 1', 'zip_code' => '6020', 'city' => 'Innsbruck'])->assertRedirect();
    $loc = Location::sole();
    $date = CourseDate::factory()->create(['location_id' => $loc->id]);

    $this->delete("/de/admin/orte/{$loc->id}")->assertSessionHasErrors('location');
    expect($loc->fresh())->not->toBeNull()->and($date->fresh()->location_id)->toBe($loc->id);

    $date->delete();
    $this->delete("/de/admin/orte/{$loc->id}")->assertRedirect();
    expect($loc->fresh())->toBeNull();
});

it('löscht Trainer nur ohne Termine', function () {
    $trainer = Trainer::factory()->create();
    $date = CourseDate::factory()->create(['trainer_id' => $trainer->id]);

    $this->delete("/de/admin/trainer/{$trainer->id}")->assertSessionHasErrors('trainer');
    expect($trainer->fresh())->not->toBeNull()->and($date->fresh()->trainer_id)->toBe($trainer->id);

    $date->delete();
    $this->delete("/de/admin/trainer/{$trainer->id}")->assertRedirect();
    expect($trainer->fresh())->toBeNull();
});

it('verknüpft Trainer nur mit Trainer-Konten', function () {
    $kunde = User::factory()->create();
    $trainerUser = User::factory()->trainer()->create();

    $this->post('/de/admin/trainer', ['first_name' => 'Anna', 'last_name' => 'Huber', 'user_id' => $kunde->id])->assertSessionHasErrors('user_id');
    $this->post('/de/admin/trainer', ['first_name' => 'Anna', 'last_name' => 'Huber', 'user_id' => $trainerUser->id])->assertSessionHasNoErrors();

    expect(Trainer::sole()->user_id)->toBe($trainerUser->id);
});

it('listet Stammdaten durchsuchbar', function () {
    Location::factory()->create(['name' => 'Hallenbad West']);
    Location::factory()->create(['name' => 'Studio Altstadt']);

    $this->get('/de/admin/orte?q=hallen')->assertOk()->assertSee('Hallenbad West')->assertDontSee('Studio Altstadt');
    $this->get('/de/admin/sportarten')->assertOk();
    $this->get('/de/admin/kategorien')->assertOk();
    $this->get('/de/admin/trainer')->assertOk();
});

it('zeigt den Grund an, wenn das Löschen gesperrt ist', function () {
    $loc = Location::factory()->create();
    CourseDate::factory()->create(['location_id' => $loc->id]);

    $this->from('/de/admin/orte')->followingRedirects()->delete("/de/admin/orte/{$loc->id}")
        ->assertOk()
        ->assertSee('Dieser Ort ist noch Terminen zugeordnet.');
});
