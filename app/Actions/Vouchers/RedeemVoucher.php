<?php

namespace App\Actions\Vouchers;

use App\Enums\BookingStatus;
use App\Enums\PaymentType;
use App\Enums\VoucherStatus;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Support\VoucherCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Löst einen Gutschein auf eine Buchung ein: Gutschrift im Zahlungsjournal, höchstens der offene Betrag.
 */
final class RedeemVoucher
{
    /** Übersetzungsschlüssel der Meldung für ungültige Codes. */
    public const INVALID = 'booking.voucher.invalid';

    public function handle(string $code, Booking $booking, ?User $by = null, ?int $maxCents = null): VoucherRedemption
    {
        $code = VoucherCode::normalize($code);

        return DB::transaction(function () use ($code, $booking, $by, $maxCents) {
            $voucher = Voucher::where('code', $code)->lockForUpdate()->first();
            if (! $voucher || ! $voucher->isRedeemable()) {
                throw ValidationException::withMessages(['voucher_code' => __(self::INVALID)]);
            }

            // Auch die Buchung sperren: zwei gleichzeitige Gutschriften dürfen den offenen Betrag nicht doppelt nutzen.
            // Reihenfolge immer Gutschein → Buchung.
            $booking = Booking::with('payments')->lockForUpdate()->findOrFail($booking->id);
            if ($booking->status !== BookingStatus::Confirmed) {
                throw ValidationException::withMessages(['voucher_code' => __('booking.voucher.only_confirmed')]);
            }
            $amount = min($voucher->remaining_cents, $booking->openCents(), $maxCents ?? PHP_INT_MAX);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['voucher_code' => __('booking.voucher.nothing_open')]);
            }

            $payment = new BookingPayment(['type' => PaymentType::Credit, 'amount_cents' => $amount, 'method' => 'Gutschein', 'booked_on' => today(), 'note' => 'Gutschein '.$voucher->code]);
            $payment->booking_id = $booking->id;
            $payment->created_by = $by?->id;
            $payment->save();

            $redemption = new VoucherRedemption;
            $redemption->forceFill([
                'voucher_id' => $voucher->id,
                'booking_id' => $booking->id,
                'booking_payment_id' => $payment->id,
                'amount_cents' => $amount,
                'redeemed_by' => $by?->id,
            ])->save();

            $voucher->remaining_cents -= $amount;
            if ($voucher->remaining_cents === 0) {
                $voucher->status = VoucherStatus::Redeemed;
            }
            $voucher->save();

            return $redemption;
        });
    }

    /**
     * Löscht einen Journal-Eintrag; war es eine Gutschein-Gutschrift, geht der Betrag auf den Gutschein zurück.
     */
    public function revert(BookingPayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $redemption = VoucherRedemption::where('booking_payment_id', $payment->id)->first();
            if ($redemption) {
                $voucher = Voucher::lockForUpdate()->findOrFail($redemption->voucher_id);
                $voucher->remaining_cents += $redemption->amount_cents;
                if ($voucher->status === VoucherStatus::Redeemed) {
                    $voucher->status = VoucherStatus::Active;
                }
                $voucher->save();
                $redemption->delete();
            }
            $payment->delete();
        });
    }
}
