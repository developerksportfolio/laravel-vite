<?php

use App\Models\Course;

it('zeigt eine deutsche 404-Seite im Layout', function () {
    $this->get('/de/gibt-es-wirklich-nicht')->assertNotFound()->assertSee('Seite nicht gefunden')->assertSee('Kurse ansehen');
});

it('setzt Meta-Beschreibung und Canonical', function () {
    $c = Course::factory()->create(['summary' => 'Sicher schwimmen lernen.']);

    $this->get("/de/kurse/{$c->slug}")
        ->assertSee('<meta name="description" content="Sicher schwimmen lernen.">', false)
        ->assertSee('<link rel="canonical" href="'.url("/de/kurse/{$c->slug}").'">', false);
});
