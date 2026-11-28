<?php

use App\Actions\Vouchers\RedeemVoucher;
use App\Enums\VoucherSource;
use App\Enums\VoucherStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\Voucher;
use App\Notifications\VoucherActivated;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => $this->actingAs(User::factory()->mitarbeiter()->create()));

it('schaltet eine Anfrage frei, vergibt Code und Gültigkeit und schickt das PDF', function () {
    Notification::fake();
    $this->travelTo(Carbon::parse('2026-11-22 10:00'));
    $v = Voucher::factory()->create(['status' => VoucherStatus::Requested, 'buyer_email' => 'k@example.at']);

    $this->post(route('admin.vouchers.activate', $v), ['payment_method' => 'Überweisung'])->assertRedirect(route('admin.vouchers.show', $v));

    $v->refresh();
    expect([$v->status, $v->valid_until->toDateString(), $v->payment_method, $v->activated_at->toDateString()])
        ->toBe([VoucherStatus::Active, '2029-12-31', 'Überweisung', '2026-11-22'])
        ->and($v->code)->toMatch('/^[A-Z2-9]{4}-[A-Z2-9]{4}$/');
    Notification::assertSentOnDemand(VoucherActivated::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'k@example.at');
});

it('schaltet nicht doppelt frei', function () {
    $v = Voucher::factory()->active()->create();
    $code = $v->code;

    $this->post(route('admin.vouchers.activate', $v), ['payment_method' => 'Bar'])->assertSessionHasErrors('status');
    expect($v->refresh()->code)->toBe($code);
});

it('prüft die Zahlungsart', function () {
    $v = Voucher::factory()->create();
    $this->post(route('admin.vouchers.activate', $v), ['payment_method' => 'Bitcoin'])->assertSessionHasErrors('payment_method');
});

it('stellt direkt aus und liefert das PDF', function () {
    Notification::fake();
    $this->post(route('admin.vouchers.store'), ['value' => '30,00', 'buyer_name' => 'Kasse', 'recipient_name' => 'Max', 'payment_method' => 'Bar'])->assertRedirect();

    $v = Voucher::sole();
    expect([$v->status, $v->source, $v->value_cents, $v->remaining_cents, $v->created_by])->toBe([VoucherStatus::Active, VoucherSource::Admin, 3000, 3000, auth()->id()]);
    Notification::assertNothingSent();
    $this->get(route('admin.vouchers.pdf', $v))->assertOk()->assertHeader('content-type', 'application/pdf');

    $this->post(route('admin.vouchers.store'), ['value' => '20', 'buyer_name' => 'Eva', 'buyer_email' => 'eva@example.at', 'payment_method' => 'Bar']);
    Notification::assertSentOnDemand(VoucherActivated::class);
});

it('storniert Anfragen, aber keine eingelösten Gutscheine', function () {
    $anfrage = Voucher::factory()->create();
    $this->post(route('admin.vouchers.cancel', $anfrage))->assertRedirect();
    expect([$anfrage->refresh()->status, $anfrage->cancelled_at])->not->toContain(null)->and($anfrage->status)->toBe(VoucherStatus::Cancelled);

    $eingeloest = Voucher::factory()->active()->create();
    app(RedeemVoucher::class)->handle($eingeloest->code, Booking::factory()->create(['price_cents' => 1000]));
    $this->post(route('admin.vouchers.cancel', $eingeloest))->assertSessionHasErrors(['status' => 'Bereits eingelöste Gutscheine können nicht storniert werden.']);
});

it('sucht nach Code, Bestellnummer und Namen und filtert nach Status', function () {
    $a = Voucher::factory()->active()->create(['code' => 'ABCD-EFGH', 'buyer_name' => 'Anna Alt']);
    $b = Voucher::factory()->create(['buyer_name' => 'Bert Bestell']);

    $this->get('/de/admin/gutscheine?q=abcd efgh')->assertOk()->assertSee('Anna Alt')->assertDontSee('Bert Bestell');
    $this->get('/de/admin/gutscheine?q=G-'.$b->id)->assertSee('Bert Bestell')->assertDontSee('Anna Alt');
    $this->get('/de/admin/gutscheine?status=requested')->assertSee('Bert Bestell')->assertDontSee('Anna Alt');
    $this->get(route('admin.vouchers.show', $a))->assertOk()->assertSee('ABCD-EFGH');
});

it('sperrt Gutscheine für Trainer und Kunden', function () {
    $this->actingAs(User::factory()->trainer()->create())->get('/de/admin/gutscheine')->assertForbidden();
    $this->actingAs(User::factory()->create())->get('/de/admin/gutscheine')->assertForbidden();
});
