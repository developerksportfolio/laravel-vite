<?php

use App\Actions\Vouchers\RedeemVoucher;
use App\Enums\PaymentType;
use App\Enums\VoucherStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

it('löst teilweise ein und begrenzt auf den offenen Betrag', function () {
    $v = Voucher::factory()->active()->create(['code' => 'ABCD-EFGH', 'value_cents' => 10000, 'remaining_cents' => 10000]);
    $b = Booking::factory()->create(['price_cents' => 6000]);

    $r = app(RedeemVoucher::class)->handle('abcd efgh', $b);

    expect([$r->amount_cents, $v->refresh()->remaining_cents, $v->status, $b->refresh()->openCents()])->toBe([6000, 4000, VoucherStatus::Active, 0])
        ->and($b->payments->sole()->type)->toBe(PaymentType::Credit)
        ->and($b->payments->sole()->note)->toBe('Gutschein ABCD-EFGH');

    $b2 = Booking::factory()->create(['price_cents' => 8900]);
    app(RedeemVoucher::class)->handle('ABCD-EFGH', $b2);
    expect([$v->refresh()->remaining_cents, $v->status, $b2->refresh()->openCents()])->toBe([0, VoucherStatus::Redeemed, 4900]);
});

it('begrenzt auf einen Höchstbetrag', function () {
    Voucher::factory()->active()->create(['code' => 'ABCD-EFGH', 'remaining_cents' => 10000, 'value_cents' => 10000]);
    $r = app(RedeemVoucher::class)->handle('ABCD-EFGH', Booking::factory()->create(['price_cents' => 6000]), maxCents: 2500);

    expect($r->amount_cents)->toBe(2500);
});

it('lehnt nicht einlösbare Gutscheine mit derselben Meldung ab', function (string $state) {
    $code = match ($state) {
        'unbekannt' => 'ZZZZ-ZZZZ',
        'angefragt' => Voucher::factory()->create(['status' => VoucherStatus::Requested, 'code' => 'AAAA-BBBB'])->code,
        'storniert' => Voucher::factory()->active()->create(['status' => VoucherStatus::Cancelled])->code,
        'abgelaufen' => Voucher::factory()->active()->create(['valid_until' => today()->subDay()])->code,
        'aufgebraucht' => Voucher::factory()->active()->create(['remaining_cents' => 0, 'status' => VoucherStatus::Redeemed])->code,
    };

    expect(fn () => app(RedeemVoucher::class)->handle($code, Booking::factory()->create(['price_cents' => 5000])))
        ->toThrow(ValidationException::class, 'Dieser Gutscheincode ist ungültig oder nicht mehr einlösbar.');
})->with(['unbekannt', 'angefragt', 'storniert', 'abgelaufen', 'aufgebraucht']);

it('löst nur auf bestätigte Buchungen mit offenem Betrag ein', function () {
    $v = Voucher::factory()->active()->create();

    expect(fn () => app(RedeemVoucher::class)->handle($v->code, Booking::factory()->waitlist()->create(['price_cents' => 5000])))
        ->toThrow(ValidationException::class, 'Gutscheine können nur auf bestätigte Buchungen eingelöst werden.')
        ->and(fn () => app(RedeemVoucher::class)->handle($v->code, Booking::factory()->create(['price_cents' => null])))
        ->toThrow(ValidationException::class, 'Für diese Buchung ist nichts mehr offen.');
    expect($v->refresh()->remaining_cents)->toBe($v->value_cents);
});

it('verbraucht bei zwei Einlösungen nie mehr als den Restwert', function () {
    $v = Voucher::factory()->active()->create(['value_cents' => 5000, 'remaining_cents' => 5000]);
    app(RedeemVoucher::class)->handle($v->code, Booking::factory()->create(['price_cents' => 5000]));

    expect(fn () => app(RedeemVoucher::class)->handle($v->code, Booking::factory()->create(['price_cents' => 5000])))
        ->toThrow(ValidationException::class);
    expect((int) VoucherRedemption::sum('amount_cents'))->toBe(5000);
});

it('lädt den Gutschein wieder auf, wenn die Gutschrift gelöscht wird', function () {
    $v = Voucher::factory()->active()->create(['value_cents' => 5000, 'remaining_cents' => 5000]);
    $b = Booking::factory()->create(['price_cents' => 5000]);
    $r = app(RedeemVoucher::class)->handle($v->code, $b);
    expect($v->refresh()->status)->toBe(VoucherStatus::Redeemed);

    $this->actingAs(User::factory()->mitarbeiter()->create())
        ->delete("/de/admin/buchungen/{$b->id}/zahlungen/{$r->booking_payment_id}")->assertRedirect();

    expect([$v->refresh()->remaining_cents, $v->status, VoucherRedemption::count()])->toBe([5000, VoucherStatus::Active, 0]);
});

it('berechnet die Gültigkeit bis Jahresende', function () {
    expect(Voucher::validUntilFor(Carbon::parse('2026-11-22'), 3)?->toDateString())->toBe('2029-12-31')
        ->and(Voucher::validUntilFor(Carbon::parse('2026-11-22'), null))->toBeNull();
});

it('sperrt beim Einlösen auch die Buchung', function () {
    $v = Voucher::factory()->active()->create();
    $b = Booking::factory()->create(['price_cents' => 3000]);
    $queries = [];
    DB::listen(function ($q) use (&$queries) {
        $queries[] = $q->sql;
    });

    app(RedeemVoucher::class)->handle($v->code, $b);

    expect(collect($queries)->contains(fn ($sql) => str_contains($sql, 'from `bookings`') && str_contains($sql, 'for update')))->toBeTrue();
});
