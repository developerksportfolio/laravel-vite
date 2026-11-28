<?php

namespace App\Actions\Vouchers;

use App\Enums\VoucherStatus;
use App\Models\User;
use App\Models\Voucher;
use App\Notifications\VoucherActivated;
use App\Support\Locale;
use App\Support\Settings;
use App\Support\VoucherCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Schaltet eine bezahlte Anfrage frei: Code, Gültigkeit, Mail mit PDF an den Besteller.
 */
final class ActivateVoucher
{
    public function handle(Voucher $voucher, string $paymentMethod, User $by): Voucher
    {
        $voucher = DB::transaction(function () use ($voucher, $paymentMethod, $by) {
            $voucher = Voucher::lockForUpdate()->findOrFail($voucher->id);
            if ($voucher->status !== VoucherStatus::Requested) {
                throw ValidationException::withMessages(['status' => __('admin.vouchers.only_requested')]);
            }

            self::activate($voucher, $paymentMethod);
            $voucher->created_by ??= $by->id;
            $voucher->save();

            return $voucher;
        });

        self::notify($voucher);

        return $voucher;
    }

    /** Setzt Code, Status und Gültigkeit (ohne zu speichern). */
    public static function activate(Voucher $voucher, ?string $paymentMethod): void
    {
        $voucher->code = VoucherCode::unique();
        // Mail und PDF gehen in dieser Sprache raus; ohne Angabe die des auslösenden Teammitglieds.
        $voucher->locale ??= app()->getLocale();
        $voucher->status = VoucherStatus::Active;
        $voucher->payment_method = $paymentMethod;
        $voucher->activated_at = now();
        $voucher->valid_until = Voucher::validUntilFor(now(), app(Settings::class)->voucherValidYears());
    }

    public static function notify(Voucher $voucher): void
    {
        if ($voucher->buyer_email) {
            Notification::route('mail', $voucher->buyer_email)->notify((new VoucherActivated($voucher))->locale(Locale::forCustomer($voucher->locale)));
        }
    }
}
