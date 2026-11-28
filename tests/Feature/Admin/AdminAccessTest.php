<?php

use App\Models\User;

it('lässt Admins und Mitarbeiter Inhalte verwalten', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create())->get('/de/admin/kurse')->assertOk();
})->with(['admin', 'mitarbeiter']);

it('sperrt Trainer und Kunden von der Inhaltsverwaltung aus', function (?string $state) {
    $user = $state ? User::factory()->{$state}()->create() : User::factory()->create();

    $this->actingAs($user)->get('/de/admin/kurse')->assertForbidden();
})->with(['trainer', null]);

it('zeigt die Navigation passend zur Rolle', function () {
    $this->actingAs(User::factory()->mitarbeiter()->create())->get('/de/admin')
        ->assertSee(route('admin.courses.index'), false)->assertDontSee(route('admin.settings.edit'), false);

    $this->actingAs(User::factory()->trainer()->create())->get('/de/admin')
        ->assertDontSee(route('admin.courses.index'), false);
});
