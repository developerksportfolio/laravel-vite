<?php

use App\Models\User;

it('macht die Hauptmenüs aufklappbar und öffnet die Gruppe der aktuellen Seite', function () {
    $html = $this->actingAs(User::factory()->admin()->create())->get('/de/admin/gutschein-vorlagen')->assertOk()->getContent();

    // Gruppe „Gutscheine“ ist offen, „Inhalte“ zu – beide mit Schalter.
    expect($html)
        ->toContain('data-bs-target="#nav-gutscheine"')
        ->toContain('data-bs-target="#nav-inhalte"')
        ->toMatch('/id="nav-gutscheine" class="[^"]*collapse show/')
        ->toMatch('/id="nav-inhalte" class="[^"]*collapse"/')
        ->toMatch('/data-bs-target="#nav-gutscheine"[^>]*aria-expanded="true"/')
        ->toMatch('/data-bs-target="#nav-inhalte"[^>]*aria-expanded="false"/');
});
