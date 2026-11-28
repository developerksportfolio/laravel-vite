<?php

namespace App\Enums;

enum PaymentType: string
{
    case Payment = 'payment';
    case Credit = 'credit';
    case CancellationFee = 'cancellation_fee';
    case Admission = 'admission';

    public function label(): string
    {
        return (string) __('enums.payment_type.'.$this->value);
    }

    /** Erhöht die Forderung (statt sie zu begleichen). */
    public function isCharge(): bool
    {
        return in_array($this, [self::CancellationFee, self::Admission], true);
    }

    /**
     * @return list<string>
     */
    public static function chargeValues(): array
    {
        return array_values(array_map(fn (self $t) => $t->value, array_filter(self::cases(), fn (self $t) => $t->isCharge())));
    }

    /**
     * @return list<string>
     */
    public static function settlementValues(): array
    {
        return array_values(array_map(fn (self $t) => $t->value, array_filter(self::cases(), fn (self $t) => ! $t->isCharge())));
    }
}
