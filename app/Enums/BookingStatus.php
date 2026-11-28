<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Confirmed = 'confirmed';
    case Waitlist = 'waitlist';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return (string) __('enums.booking_status.'.$this->value);
    }
}
