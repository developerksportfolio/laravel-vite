<?php

use App\Enums\Role;

it('liefert deutsche Bezeichnungen', function () {
    expect(Role::Kunde->label())->toBe('Kunde')
        ->and(Role::Admin->label())->toBe('Administrator')
        ->and(Role::Mitarbeiter->label())->toBe('Mitarbeiter')
        ->and(Role::Trainer->label())->toBe('Trainer');
});

it('erlaubt Admin-Bereich nur für Personal', function () {
    expect(Role::Admin->canAccessAdmin())->toBeTrue()
        ->and(Role::Mitarbeiter->canAccessAdmin())->toBeTrue()
        ->and(Role::Trainer->canAccessAdmin())->toBeTrue()
        ->and(Role::Kunde->canAccessAdmin())->toBeFalse();
});
