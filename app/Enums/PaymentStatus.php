<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Open = 'open';
    case Partial = 'partial';
    case Paid = 'paid';
    case None = 'none';

    public function label(): string
    {
        return (string) __('enums.payment_status.'.$this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Open => 'danger',
            self::Partial => 'warning',
            self::Paid => 'success',
            self::None => 'secondary',
        };
    }
}
