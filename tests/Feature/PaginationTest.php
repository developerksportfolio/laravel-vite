<?php

use App\Models\Booking;
use App\Models\User;

it('rendert die Seitennavigation im Bootstrap-Stil statt mit Tailwind-Symbolen', function () {
    Booking::factory()->count(21)->create();

    $html = $this->actingAs(User::factory()->mitarbeiter()->create())->get('/de/admin/buchungen')->assertOk()->getContent();

    expect($html)->toContain('class="pagination')->toContain('page-link')
        ->not->toContain('w-5 h-5')->not->toContain('relative inline-flex');
});
