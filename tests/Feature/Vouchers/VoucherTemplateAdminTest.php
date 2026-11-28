<?php

use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;
use App\Support\Settings;

beforeEach(fn () => $this->actingAs(User::factory()->mitarbeiter()->create()));

it('legt eine Vorlage mit sortierten, eindeutigen Werten an', function () {
    $this->post('/de/admin/gutschein-vorlagen', ['title' => 'Schwimm-Gutschein', 'values' => '100, 25,50 ; 50', 'description' => '<p>Hallo</p>', 'is_published' => '1'])
        ->assertRedirect(route('admin.voucher-templates.index'));

    $t = VoucherTemplate::sole();
    expect([$t->slug, $t->values, $t->is_published])->toBe(['schwimm-gutschein', [2550, 5000, 10000], true]);
});

it('prüft die Werte', function (string $values) {
    $this->post('/de/admin/gutschein-vorlagen', ['title' => 'X', 'values' => $values])->assertSessionHasErrors('values');
})->with(['abc', '', '0', '100000']);

it('bearbeitet und listet Vorlagen', function () {
    $t = VoucherTemplate::factory()->create(['title' => 'Alt']);
    $this->put("/de/admin/gutschein-vorlagen/{$t->id}", ['title' => 'Neu', 'values' => '30'])->assertRedirect();
    expect([$t->refresh()->title, $t->values])->toBe(['Neu', [3000]]);
    $this->get('/de/admin/gutschein-vorlagen')->assertOk()->assertSee('Neu')->assertSee('30,00');
});

it('löscht keine Vorlage, die schon verwendet wurde', function () {
    $t = VoucherTemplate::factory()->create();
    Voucher::factory()->create(['voucher_template_id' => $t->id]);

    $this->delete("/de/admin/gutschein-vorlagen/{$t->id}")->assertSessionHasErrors(['template' => 'Diese Vorlage wurde bereits verwendet – stattdessen auf Entwurf setzen.']);
    expect($t->fresh())->not->toBeNull();

    $frei = VoucherTemplate::factory()->create();
    $this->delete("/de/admin/gutschein-vorlagen/{$frei->id}")->assertRedirect();
    expect($frei->fresh())->toBeNull();
});

it('sperrt Vorlagen für Trainer und Kunden', function () {
    $this->actingAs(User::factory()->trainer()->create())->get('/de/admin/gutschein-vorlagen')->assertForbidden();
    $this->actingAs(User::factory()->create())->get('/de/admin/gutschein-vorlagen')->assertForbidden();
});

it('speichert Gutschein-Einstellungen als Admin', function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->put('/de/admin/einstellungen', ['site_name' => 'Kursplatz', 'accent_color' => '#0e7490', 'voucher_valid_years' => '5', 'voucher_payment_info' => 'IBAN AT61 1904 3002 3457 3201'])
        ->assertSessionHasNoErrors();

    $s = app(Settings::class);
    expect([$s->voucherValidYears(), $s->get('voucher_payment_info')])->toBe([5, 'IBAN AT61 1904 3002 3457 3201']);

    $this->put('/de/admin/einstellungen', ['site_name' => 'Kursplatz', 'accent_color' => '#0e7490', 'voucher_valid_years' => ''])->assertSessionHasNoErrors();
    expect(app(Settings::class)->voucherValidYears())->toBeNull();
    $this->put('/de/admin/einstellungen', ['site_name' => 'Kursplatz', 'accent_color' => '#0e7490', 'voucher_valid_years' => '99'])->assertSessionHasErrors('voucher_valid_years');
});
