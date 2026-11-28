<?php

namespace App\Actions\Vouchers;

use App\Enums\VoucherSource;
use App\Enums\VoucherStatus;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;
use App\Notifications\VoucherRequested;
use App\Notifications\VoucherRequestedForProvider;
use App\Support\Settings;
use Illuminate\Support\Facades\Notification;

/**
 * Gutschein-Bestellung als Anfrage (ohne Online-Zahlung): das Team schaltet nach Zahlungseingang frei.
 */
final class OrderVoucher
{
    /**
     * @param  array{value_cents: int, recipient_name?: ?string, message?: ?string}  $data
     */
    public function handle(VoucherTemplate $template, User $buyer, array $data): Voucher
    {
        $voucher = new Voucher([
            'voucher_template_id' => $template->id,
            'value_cents' => $data['value_cents'],
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'recipient_name' => $data['recipient_name'] ?? null,
            'message' => $data['message'] ?? null,
        ]);
        $voucher->remaining_cents = $data['value_cents'];
        $voucher->status = VoucherStatus::Requested;
        $voucher->source = VoucherSource::Order;
        $voucher->buyer_id = $buyer->id;
        $voucher->locale = app()->getLocale();
        $voucher->save();

        $buyer->notify(new VoucherRequested($voucher));
        if ($provider = app(Settings::class)->get('contact_email')) {
            Notification::route('mail', $provider)->notify((new VoucherRequestedForProvider($voucher))->locale(app(Settings::class)->teamLocale()));
        }

        return $voucher;
    }
}
