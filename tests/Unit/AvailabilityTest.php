<?php

use App\Enums\Availability;

it('berechnet den Platzstatus', function (int $cap, int $conf, int $wcap, int $wait, Availability $exp) {
    expect(Availability::for($cap, $conf, $wcap, $wait))->toBe($exp);
})->with([
    'viel frei' => [12, 3, 5, 0, Availability::Free],
    'genau Schwelle (3 von 12)' => [12, 9, 5, 0, Availability::AlmostFull],
    'kleiner Kurs, 2 frei' => [6, 4, 5, 0, Availability::AlmostFull],
    'voll, Warteliste offen' => [10, 10, 5, 2, Availability::Waitlist],
    'voll, Warteliste voll' => [10, 10, 5, 5, Availability::Full],
    'voll, keine Warteliste' => [10, 10, 0, 0, Availability::Full],
    'Kapazität 0' => [0, 0, 0, 0, Availability::Full],
    'Kapazität 0 mit Warteliste' => [0, 0, 3, 0, Availability::Waitlist],
    'überbucht' => [10, 12, 0, 0, Availability::Full],
]);

it('liefert deutsche Bezeichnungen und Badge-Klassen', function () {
    expect(Availability::Free->label())->toBe('Plätze frei')
        ->and(Availability::AlmostFull->badgeClass())->toBe('badge-almost')
        ->and(Availability::Full->label())->toBe('ausgebucht');
});
