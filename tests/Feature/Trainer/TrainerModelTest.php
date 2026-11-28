<?php

use App\Enums\BillingStatus;
use App\Enums\Role;
use App\Models\CourseDate;
use App\Models\Trainer;
use App\Models\TrainerBilling;
use App\Models\TrainerPayout;
use App\Models\User;
use App\Support\Decimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

it('berechnet den Betrag wie im Altbestand und rundet auf Cent', function () {
    expect(TrainerBilling::calculate(2850, '1.25', '0.75', 7))->toBe(18703)
        ->and(TrainerBilling::calculate(3000, '1.00', '0.75', 8))->toBe(18000)
        ->and(TrainerBilling::calculate(2850, '1.00', '0.75', 7))->toBe(14963);
});

it('berechnet den Saldo aus Vorjahr, freigegebenen Abrechnungen und Auszahlungen', function () {
    $t = Trainer::factory()->create();
    $t->opening_balance_cents = -5000;
    $t->save();
    TrainerBilling::factory()->for($t)->create(['status' => BillingStatus::Approved, 'amount_cents' => 20000]);
    TrainerBilling::factory()->for($t)->create(['status' => BillingStatus::Submitted, 'amount_cents' => 9999]);
    TrainerPayout::factory()->for($t)->create(['amount_cents' => 10000]);

    expect($t->balanceCents())->toBe(5000);
});

it('speichert IBAN und BIC verschlüsselt', function () {
    $t = Trainer::factory()->create();
    $t->iban = 'AT611904300234573201';
    $t->bic = 'BKAUATWW';
    $t->save();

    expect(DB::table('trainers')->where('id', $t->id)->value('iban'))->not->toContain('AT61')
        ->and(DB::table('trainers')->where('id', $t->id)->value('bic'))->not->toContain('BKAU')
        ->and($t->fresh()->iban)->toBe('AT611904300234573201');
});

it('liest Dezimalzahlen mit Komma oder Punkt', function (?string $in, ?string $out) {
    expect(Decimal::parse($in))->toBe($out);
})->with([['0,75', '0.75'], ['1', '1.00'], ['1.5', '1.50'], ['abc', null], ['1,234', null], ['', null], [null, null]]);

it('formatiert Dezimalzahlen deutsch', function () {
    expect(Decimal::format('0.75'))->toBe('0,75');
});

it('leitet Stunden je Einheit aus der Uhrzeit ab', function () {
    expect(CourseDate::factory()->make(['time_from' => '16:00', 'time_to' => '16:45'])->hoursPerUnit())->toBe('0.75')
        ->and(CourseDate::factory()->make(['time_from' => '09:00:00', 'time_to' => '10:30:00'])->hoursPerUnit())->toBe('1.50')
        ->and(CourseDate::factory()->make(['time_from' => null, 'time_to' => null])->hoursPerUnit())->toBeNull();
});

it('verknüpft Konto und Trainer-Datensatz', function () {
    $u = User::factory()->trainer()->create();
    $t = Trainer::factory()->create(['user_id' => $u->id]);

    expect($u->trainer->is($t))->toBeTrue();
});

it('öffnet den Trainer-Bereich nur für Trainer', function (Role $role, bool $ok) {
    expect(Gate::forUser(User::factory()->create(['role' => $role]))->allows('trainer-area'))->toBe($ok);
})->with([[Role::Trainer, true], [Role::Admin, false], [Role::Mitarbeiter, false], [Role::Kunde, false]]);
