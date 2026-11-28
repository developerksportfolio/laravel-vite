<?php

use App\Enums\BillingStatus;
use App\Models\CourseDate;
use App\Models\Trainer;
use App\Models\TrainerBilling;
use App\Models\TrainerPayout;
use App\Models\User;
use App\Support\Money;

beforeEach(function () {
    $this->user = User::factory()->trainer()->create();
    $this->trainer = Trainer::factory()->create(['user_id' => $this->user->id]);
    $this->trainer->hourly_wage_cents = 2850;
    $this->trainer->save();
    $this->date = CourseDate::factory()->create(['trainer_id' => $this->trainer->id, 'units' => 8, 'time_from' => '16:00', 'time_to' => '16:45']);
    $this->actingAs($this->user);
});

function abrechnung(array $data = [])
{
    return test()->post('/de/admin/mein-bereich/abrechnungen', array_merge([
        'course_date_id' => test()->date->id, 'period' => now()->format('Y-m'), 'units' => 7, 'hours_per_unit' => '0,75',
    ], $data));
}

it('schlägt Einheiten, Stunden und Lohn aus dem Termin vor', function () {
    $this->get('/de/admin/mein-bereich/abrechnungen/neu?termin='.$this->date->id)->assertOk()
        ->assertSee('value="8"', false)->assertSee('value="0,75"', false)->assertSee(Money::format(2850));
});

it('legt eine Abrechnung an, berechnet den Betrag und reicht sie ein', function () {
    abrechnung()->assertRedirect('/de/admin/mein-bereich/abrechnungen');

    $b = TrainerBilling::sole();
    expect([$b->status, $b->hourly_wage_cents, $b->value_factor, $b->amount_cents, $b->trainer_id])
        ->toBe([BillingStatus::Draft, 2850, '1.00', 14963, $this->trainer->id]);

    $this->post("/de/admin/mein-bereich/abrechnungen/{$b->id}/einreichen")->assertRedirect();
    expect($b->refresh()->status)->toBe(BillingStatus::Submitted)->and($b->submitted_at)->not->toBeNull();
});

it('lässt Entwürfe bearbeiten und löschen, ohne den Wertfaktor zu ändern', function () {
    $b = TrainerBilling::factory()->for($this->trainer)->create(['course_date_id' => $this->date->id, 'hourly_wage_cents' => 2850, 'value_factor' => '1.20']);

    $this->put("/de/admin/mein-bereich/abrechnungen/{$b->id}", ['course_date_id' => $this->date->id, 'period' => $b->period, 'units' => 4, 'hours_per_unit' => '1', 'value_factor' => '3'])
        ->assertRedirect();
    $b->refresh();
    expect([$b->units, $b->value_factor, $b->amount_cents])->toBe([4, '1.20', 13680]);

    $this->delete("/de/admin/mein-bereich/abrechnungen/{$b->id}")->assertRedirect();
    expect(TrainerBilling::count())->toBe(0);
});

it('rechnet nicht für fremde Termine ab und verhindert doppelte Monate', function () {
    abrechnung(['course_date_id' => CourseDate::factory()->create()->id])->assertSessionHasErrors('course_date_id');

    TrainerBilling::factory()->for($this->trainer)->create(['course_date_id' => $this->date->id, 'period' => now()->format('Y-m')]);
    abrechnung()->assertSessionHasErrors(['course_date_id' => 'Für diesen Termin gibt es in diesem Monat schon eine Abrechnung.']);
});

it('verlangt einen hinterlegten Stundenlohn', function () {
    $this->trainer->hourly_wage_cents = null;
    $this->trainer->save();

    abrechnung()->assertSessionHasErrors(['course_date_id' => 'Für dich ist noch kein Stundenlohn hinterlegt. Bitte wende dich an die Verwaltung.']);
});

it('sperrt eingereichte und freigegebene Abrechnungen', function (BillingStatus $status) {
    $b = TrainerBilling::factory()->for($this->trainer)->create(['status' => $status, 'units' => 3, 'course_date_id' => $this->date->id]);

    $this->put("/de/admin/mein-bereich/abrechnungen/{$b->id}", ['course_date_id' => $this->date->id, 'period' => $b->period, 'units' => 99, 'hours_per_unit' => '1'])->assertForbidden();
    $this->delete("/de/admin/mein-bereich/abrechnungen/{$b->id}")->assertForbidden();
    $this->post("/de/admin/mein-bereich/abrechnungen/{$b->id}/einreichen")->assertForbidden();
    expect($b->refresh()->units)->toBe(3);
})->with([BillingStatus::Submitted, BillingStatus::Approved]);

it('zeigt fremde Abrechnungen nicht', function () {
    $fremd = TrainerBilling::factory()->create(['amount_cents' => 77777]);

    $this->get("/de/admin/mein-bereich/abrechnungen/{$fremd->id}/bearbeiten")->assertNotFound();
    $this->delete("/de/admin/mein-bereich/abrechnungen/{$fremd->id}")->assertNotFound();
    $this->get('/de/admin/mein-bereich/abrechnungen')->assertOk()->assertDontSee(Money::format(77777));
});

it('zeigt Saldo, Abrechnungen und Auszahlungen', function () {
    TrainerBilling::factory()->for($this->trainer)->create(['status' => BillingStatus::Approved, 'amount_cents' => 20000, 'review_note' => 'Passt']);
    TrainerPayout::factory()->for($this->trainer)->create(['amount_cents' => 25000]);

    $this->get('/de/admin/mein-bereich/abrechnungen')->assertOk()
        ->assertSee(Money::format(-5000))->assertSee('Freigegeben')->assertSee(Money::format(25000));
});

it('prüft Einheiten, Stunden und Monat', function () {
    abrechnung(['period' => now()->addMonth()->format('Y-m'), 'units' => 0, 'hours_per_unit' => '13'])
        ->assertSessionHasErrors(['period', 'units', 'hours_per_unit']);
    abrechnung(['period' => '2026-13'])->assertSessionHasErrors('period');
});

it('pflegt eigene Bankdaten und zeigt die IBAN maskiert', function () {
    $this->put('/de/admin/mein-bereich/bankdaten', ['account_holder' => 'Tom T', 'iban' => 'AT61 1904 3002 3457 3201', 'bic' => 'BKAUATWW'])->assertRedirect();

    expect($this->trainer->fresh()->iban)->toBe('AT611904300234573201');
    $this->get('/de/admin/mein-bereich/bankdaten')->assertSee('AT61 **** **** 3201')->assertDontSee('AT611904300234573201');

    $this->put('/de/admin/mein-bereich/bankdaten', ['account_holder' => 'Tom T', 'iban' => 'AT611904300234573202'])->assertSessionHasErrors('iban');
});

it('lehnt Abrechnungen über 99.999,99 € ab statt abzustürzen', function () {
    abrechnung(['units' => 500, 'hours_per_unit' => '12'])->assertSessionHasErrors(['units' => 'Der Betrag wäre höher als 99.999,99 €. Bitte Einheiten und Stunden prüfen.']);

    $this->trainer->hourly_wage_cents = 9999999;
    $this->trainer->save();
    abrechnung(['units' => 500, 'hours_per_unit' => '12'])->assertSessionHasErrors('units');
    expect(TrainerBilling::count())->toBe(0);
});
