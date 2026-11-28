<?php

namespace App\Actions\Vouchers;

use App\Enums\VoucherSource;
use App\Models\User;
use App\Models\Voucher;

/**
 * Gutschein direkt ausstellen (z. B. Verkauf vor Ort): sofort aktiv.
 */
final class IssueVoucher
{
    /**
     * @param  array{voucher_template_id?: ?int, value_cents: int, buyer_name: string, buyer_email?: ?string, recipient_name?: ?string, message?: ?string, payment_method?: ?string}  $data
     */
    public function handle(array $data, User $by, VoucherSource $source = VoucherSource::Admin): Voucher
    {
        $voucher = new Voucher([
            'voucher_template_id' => $data['voucher_template_id'] ?? null,
            'value_cents' => $data['value_cents'],
            'buyer_name' => $data['buyer_name'],
            'buyer_email' => $data['buyer_email'] ?? null,
            'recipient_name' => $data['recipient_name'] ?? null,
            'message' => $data['message'] ?? null,
        ]);
        $voucher->remaining_cents = $data['value_cents'];
        $voucher->source = $source;
        $voucher->created_by = $by->id;
        ActivateVoucher::activate($voucher, $data['payment_method'] ?? null);
        $voucher->save();

        ActivateVoucher::notify($voucher);

        return $voucher;
    }
}
