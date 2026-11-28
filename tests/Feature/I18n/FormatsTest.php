<?php

use App\Models\CourseDate;
use App\Support\Money;
use Illuminate\Support\Carbon;

it('formatiert Beträge je Sprache', function () {
    expect([Money::format(124950, 'de'), Money::format(124950, 'en'), Money::format(124950, 'sq')])
        ->toBe(["€\u{00A0}1.249,50", '€1,249.50', "1.249,50\u{00A0}€"]);
});

it('formatiert Beträge in der aktuellen Sprache', function () {
    app()->setLocale('en');
    expect(Money::format(8900))->toBe('€89.00');
    app()->setLocale('de');
    expect(Money::format(8900))->toBe("€\u{00A0}89,00");
});

it('formatiert Datumsangaben je Sprache', function () {
    $d = Carbon::parse('2026-11-25');
    expect($d->locale('de')->isoFormat(__('formats.date_weekday', [], 'de')))->toBe('Mittwoch, 25. November 2026')
        ->and($d->locale('en')->isoFormat(__('formats.date_weekday', [], 'en')))->toContain('Wednesday')->toContain('November')
        ->and($d->locale('sq')->isoFormat(__('formats.date_weekday', [], 'sq')))->toContain('nëntor');
});

it('mischt bei relativen Zeitangaben keine deutschen Wörter ins Albanische', function () {
    app()->setLocale('sq');
    expect(now()->subDays(2)->diffForHumans())->toBe('2 ditë më parë');

    app()->setLocale('de');
    expect(now()->subDays(2)->diffForHumans())->toBe('vor 2 Tagen');
});

it('nennt den Wochentag eines Termins in der aktuellen Sprache', function () {
    $date = new CourseDate(['weekday' => 3]);

    app()->setLocale('de');
    expect($date->weekday_name)->toBe('Mittwoch');
    app()->setLocale('sq');
    expect($date->weekday_name)->toBe('e mërkurë');
    app()->setLocale('en');
    expect($date->weekday_name)->toBe('Wednesday');
});
