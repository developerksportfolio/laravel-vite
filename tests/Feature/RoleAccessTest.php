<?php

use App\Models\User;

it('schickt Gäste vom Admin-Bereich zum Login', function () {
    $this->get('/de/admin')->assertRedirect(route('login'));
});

it('verweigert Kunden den Admin-Bereich', function () {
    $this->actingAs(User::factory()->create())->get('/de/admin')->assertForbidden();
});

it('lässt Personal in den Admin-Bereich', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create())
        ->get('/de/admin')
        ->assertOk()
        ->assertSee('Dashboard');
})->with(['admin', 'mitarbeiter', 'trainer']);

it('beschränkt Systemseiten auf Admins', function (string $state, int $status) {
    $this->actingAs(User::factory()->{$state}()->create())
        ->get('/de/admin/einstellungen')
        ->assertStatus($status);
})->with([['admin', 200], ['mitarbeiter', 403], ['trainer', 403]]);
