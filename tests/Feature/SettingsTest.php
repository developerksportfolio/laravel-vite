<?php

use App\Models\Setting;
use App\Support\Settings;

it('liefert Standardwerte ohne DB-Eintrag', function () {
    expect(app(Settings::class)->get('site_name'))->toBe('Kursplatz')
        ->and(app(Settings::class)->get('unbekannt', 'x'))->toBe('x');
});

it('speichert und liest Werte und leert den Cache', function () {
    $s = app(Settings::class);
    expect($s->get('site_name'))->toBe('Kursplatz');

    $s->set('site_name', 'Schwimmschule Nord');

    expect(app(Settings::class)->get('site_name'))->toBe('Schwimmschule Nord')
        ->and(Setting::find('site_name')->value)->toBe('Schwimmschule Nord');
});

it('speichert Umlaute und null', function () {
    $s = app(Settings::class);
    $s->set('contact_address', 'Hauptstraße 1, 6020 Innsbruck');
    $s->set('logo_path', null);

    expect($s->get('contact_address'))->toBe('Hauptstraße 1, 6020 Innsbruck')
        ->and($s->get('logo_path'))->toBeNull();
});
