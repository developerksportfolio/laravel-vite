<?php

namespace App\Enums;

enum VoucherStatus: string
{
    case Requested = 'requested';
    case Active = 'active';
    case Redeemed = 'redeemed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return (string) __('enums.voucher_status.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Requested => 'warning',
            self::Active => 'success',
            self::Redeemed => 'secondary',
            self::Cancelled => 'dark',
        };
    }
}
