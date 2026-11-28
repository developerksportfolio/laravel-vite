<?php

use App\Enums\Role;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

it('erlaubt manage-bookings nur Admin und Mitarbeiter', function (Role $role, bool $allowed) {
    expect(Gate::forUser(User::factory()->create(['role' => $role]))->allows('manage-bookings'))->toBe($allowed);
})->with([[Role::Admin, true], [Role::Mitarbeiter, true], [Role::Trainer, false], [Role::Kunde, false]]);

it('sperrt Buchungsseiten für Trainer, Kunden und Gäste', function (string $url) {
    $this->get($url)->assertRedirect('/de/login');
    $this->actingAs(User::factory()->trainer()->create())->get($url)->assertForbidden();
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
})->with([
    'Buchungsliste' => fn () => '/de/admin/buchungen',
    'Buchungsdetail' => fn () => '/de/admin/buchungen/'.Booking::factory()->create()->id,
    'Teilnehmer je Termin' => function () {
        $date = CourseDate::factory()->create();

        return route('admin.courses.dates.participants.index', [$date->course, $date]);
    },
    'CSV-Import' => function () {
        $date = CourseDate::factory()->create();

        return route('admin.courses.dates.participants.import', [$date->course, $date]);
    },
    'Import-Vorlage' => fn () => '/de/admin/import-vorlage.csv',
    'Personen' => fn () => '/de/admin/personen',
    'Person' => fn () => '/de/admin/personen/'.User::factory()->create()->id,
    'CSV-Export' => fn () => '/de/admin/buchungen/export.csv',
    'Excel-Export' => fn () => '/de/admin/buchungen/export.xlsx',
    'Teilnehmer-PDF' => function () {
        $date = CourseDate::factory()->create();

        return route('admin.courses.dates.participants.pdf', [$date->course, $date]);
    },
    'Druckansicht' => function () {
        $date = CourseDate::factory()->create();

        return route('admin.courses.dates.participants.print', [$date->course, $date]);
    },
]);
