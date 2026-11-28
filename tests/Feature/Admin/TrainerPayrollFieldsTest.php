<?php

use App\Models\Trainer;
use App\Models\TrainerBilling;
use App\Models\User;

it('zeigt Mitarbeitern keine Lohn- und Bankdaten und ignoriert sie beim Speichern', function () {
    $t = Trainer::factory()->create();
    $t->iban = 'AT611904300234573201';
    $t->hourly_wage_cents = 3000;
    $t->save();
    $this->actingAs(User::factory()->mitarbeiter()->create());

    $this->get("/de/admin/trainer/{$t->id}/bearbeiten")->assertOk()
        ->assertDontSee('AT611904300234573201')->assertDontSee('Stundenlohn');
    $this->put("/de/admin/trainer/{$t->id}", ['first_name' => 'A', 'last_name' => 'B', 'hourly_wage' => '99,00', 'iban' => 'DE89370400440532013000'])
        ->assertRedirect();

    $t->refresh();
    expect([$t->first_name, $t->hourly_wage_cents, $t->iban])->toBe(['A', 3000, 'AT611904300234573201']);
});

it('lässt Admins Lohn, Vorjahressaldo und Bankdaten pflegen', function () {
    $t = Trainer::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->get("/de/admin/trainer/{$t->id}/bearbeiten")->assertSee('Stundenlohn');
    $this->put("/de/admin/trainer/{$t->id}", ['first_name' => 'A', 'last_name' => 'B', 'hourly_wage' => '28,50', 'opening_balance' => '-120,00',
        'account_holder' => 'Anna B', 'iban' => 'at61 1904 3002 3457 3201', 'bic' => 'bkauatww'])->assertSessionHasNoErrors();

    $t->refresh();
    expect([$t->hourly_wage_cents, $t->opening_balance_cents, $t->account_holder, $t->iban, $t->bic])
        ->toBe([2850, -12000, 'Anna B', 'AT611904300234573201', 'BKAUATWW']);
});

it('legt neue Trainer als Admin mit Stundenlohn an', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->post('/de/admin/trainer', ['first_name' => 'Neu', 'last_name' => 'Trainer', 'hourly_wage' => '25'])->assertSessionHasNoErrors();

    expect(Trainer::where('first_name', 'Neu')->sole()->hourly_wage_cents)->toBe(2500);
});

it('lehnt eine IBAN mit falscher Prüfziffer und eine ungültige BIC ab', function () {
    $t = Trainer::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->put("/de/admin/trainer/{$t->id}", ['first_name' => 'A', 'last_name' => 'B', 'iban' => 'AT611904300234573202', 'bic' => 'XX', 'opening_balance' => '--5'])
        ->assertSessionHasErrors(['iban', 'bic', 'opening_balance']);
});

it('verhindert das Löschen von Trainern mit Abrechnungen', function () {
    $t = Trainer::factory()->create();
    TrainerBilling::factory()->for($t)->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->delete("/de/admin/trainer/{$t->id}")->assertSessionHasErrors('trainer');
    expect($t->fresh())->not->toBeNull();
});

it('lässt Mitarbeiter Trainer mit Lohn- oder Bankdaten nicht auf ein anderes Konto umhängen', function () {
    $huber = User::factory()->trainer()->create();
    $maier = User::factory()->trainer()->create();
    $t = Trainer::factory()->create(['user_id' => $huber->id]);
    $t->hourly_wage_cents = 2850;
    $t->save();
    $this->actingAs(User::factory()->mitarbeiter()->create());

    $this->put("/de/admin/trainer/{$t->id}", ['first_name' => 'A', 'last_name' => 'B', 'user_id' => $maier->id])->assertRedirect();
    expect($t->fresh()->user_id)->toBe($huber->id);

    $neu = Trainer::factory()->create();
    $this->put("/de/admin/trainer/{$neu->id}", ['first_name' => 'C', 'last_name' => 'D', 'user_id' => $maier->id])->assertRedirect();
    expect($neu->fresh()->user_id)->toBe($maier->id);
});
