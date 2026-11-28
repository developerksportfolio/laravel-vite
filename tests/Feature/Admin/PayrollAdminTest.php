<?php

use App\Enums\BillingStatus;
use App\Models\Trainer;
use App\Models\TrainerBilling;
use App\Models\TrainerPayout;
use App\Models\User;
use App\Notifications\BillingApproved;
use App\Notifications\BillingReturned;
use App\Support\Money;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
    $this->trainerUser = User::factory()->trainer()->create();
    $this->trainer = Trainer::factory()->create(['user_id' => $this->trainerUser->id, 'last_name' => 'Huber']);
});

function eingereicht(array $attrs = []): TrainerBilling
{
    return TrainerBilling::factory()->for(test()->trainer)->create(array_merge([
        'status' => BillingStatus::Submitted, 'hourly_wage_cents' => 2850, 'units' => 7, 'hours_per_unit' => '0.75', 'value_factor' => '1.00', 'amount_cents' => 14963,
    ], $attrs));
}

it('listet Trainer mit Saldo und eingereichten Abrechnungen', function () {
    eingereicht();
    TrainerBilling::factory()->for($this->trainer)->create(['status' => BillingStatus::Approved, 'amount_cents' => 30000]);

    $this->get('/de/admin/abrechnung')->assertOk()->assertSee('Huber')->assertSee(Money::format(30000))->assertSee('1 eingereicht');
    $this->get('/de/admin/abrechnung?status=submitted')->assertSee('Huber');
});

it('gibt frei, passt den Wertfaktor an und informiert den Trainer', function () {
    Notification::fake();
    $b = eingereicht();

    $this->post(route('admin.payroll.approve', $b), ['value_factor' => '1,25'])->assertRedirect();

    $b->refresh();
    expect([$b->status, $b->value_factor, $b->amount_cents, $b->approved_by, $this->trainer->balanceCents()])
        ->toBe([BillingStatus::Approved, '1.25', 18703, $this->admin->id, 18703]);
    Notification::assertSentTo($this->trainerUser, BillingApproved::class);
});

it('prüft den Wertfaktor', function () {
    $b = eingereicht();
    $this->post(route('admin.payroll.approve', $b), ['value_factor' => '0'])->assertSessionHasErrors('value_factor');
    $this->post(route('admin.payroll.approve', $b), ['value_factor' => '5,5'])->assertSessionHasErrors('value_factor');
    expect($b->refresh()->status)->toBe(BillingStatus::Submitted);
});

it('gibt nur Eingereichte frei', function () {
    $b = TrainerBilling::factory()->for($this->trainer)->create(['status' => BillingStatus::Draft]);
    $this->post(route('admin.payroll.approve', $b))->assertSessionHasErrors('status');
    expect($b->refresh()->status)->toBe(BillingStatus::Draft);
});

it('gibt mit Notiz zurück', function () {
    Notification::fake();
    $b = eingereicht();

    $this->post(route('admin.payroll.return', $b), [])->assertSessionHasErrors('note');
    $this->post(route('admin.payroll.return', $b), ['note' => 'Bitte 6 Einheiten'])->assertRedirect();

    $b->refresh();
    expect([$b->status, $b->review_note])->toBe([BillingStatus::Draft, 'Bitte 6 Einheiten']);
    Notification::assertSentTo($this->trainerUser, BillingReturned::class);
});

it('nimmt eine Freigabe nur zurück, solange danach nichts ausgezahlt wurde', function () {
    $b = eingereicht(['status' => BillingStatus::Approved, 'approved_at' => now()->subDay()]);
    TrainerPayout::factory()->for($this->trainer)->create(['paid_on' => today()]);

    $this->post(route('admin.payroll.return', $b), ['note' => 'Fehler'])
        ->assertSessionHasErrors(['status' => 'Nach dieser Freigabe wurde bereits ausgezahlt.']);
    expect($b->refresh()->status)->toBe(BillingStatus::Approved);

    $ohneAuszahlung = eingereicht(['status' => BillingStatus::Approved, 'approved_at' => now(), 'period' => '2026-01']);
    TrainerPayout::query()->delete();
    $this->post(route('admin.payroll.return', $ohneAuszahlung), ['note' => 'Korrektur'])->assertRedirect();
    expect($ohneAuszahlung->refresh()->status)->toBe(BillingStatus::Draft);
});

it('erfasst und löscht Auszahlungen und aktualisiert den Saldo', function () {
    TrainerBilling::factory()->for($this->trainer)->create(['status' => BillingStatus::Approved, 'amount_cents' => 20000]);

    $this->post(route('admin.payroll.payouts.store', $this->trainer), ['paid_on' => today()->toDateString(), 'amount' => '150,00', 'method' => 'Bar'])
        ->assertRedirect(route('admin.payroll.show', $this->trainer));
    $p = TrainerPayout::sole();
    expect([$this->trainer->balanceCents(), $p->created_by])->toBe([5000, $this->admin->id]);
    $this->get(route('admin.payroll.show', $this->trainer))->assertSee(Money::format(5000));

    $fremd = TrainerPayout::factory()->create();
    $this->delete(route('admin.payroll.payouts.destroy', [$this->trainer, $fremd]))->assertNotFound();

    $this->delete(route('admin.payroll.payouts.destroy', [$this->trainer, $p]))->assertRedirect();
    expect($this->trainer->balanceCents())->toBe(20000);
});

it('prüft Auszahlungen', function () {
    $this->post(route('admin.payroll.payouts.store', $this->trainer), ['paid_on' => 'heute', 'amount' => '0'])
        ->assertSessionHasErrors(['paid_on', 'amount']);
});

it('zeigt die Abrechnung mit Rechenweg', function () {
    $b = eingereicht();
    $this->get(route('admin.payroll.billing', $b))->assertOk()->assertSee(Money::format(2850))->assertSee('0,75')->assertSee('Freigeben');
});

it('sperrt die Trainer-Abrechnung für Mitarbeiter und Trainer', function () {
    $b = eingereicht();
    foreach ([User::factory()->mitarbeiter()->create(), $this->trainerUser] as $u) {
        $this->actingAs($u)->get('/de/admin/abrechnung')->assertForbidden();
        $this->actingAs($u)->post(route('admin.payroll.approve', $b))->assertForbidden();
    }
});

it('nimmt eine Freigabe auch nach einer rückdatierten Auszahlung nicht zurück', function () {
    $b = eingereicht(['status' => BillingStatus::Approved, 'approved_at' => now()]);
    TrainerPayout::factory()->for($this->trainer)->create(['paid_on' => today()->subDays(3)]);

    $this->post(route('admin.payroll.return', $b), ['note' => 'Fehler'])
        ->assertSessionHasErrors(['status' => 'Nach dieser Freigabe wurde bereits ausgezahlt.']);
    expect($b->refresh()->status)->toBe(BillingStatus::Approved);
});

it('lehnt eine Freigabe über 99.999,99 € ab', function () {
    $b = eingereicht(['hourly_wage_cents' => 9999999, 'units' => 1, 'hours_per_unit' => '1.00', 'amount_cents' => 9999999]);

    $this->post(route('admin.payroll.approve', $b), ['value_factor' => '2'])->assertSessionHasErrors('value_factor');
    expect($b->refresh()->status)->toBe(BillingStatus::Submitted);
});
