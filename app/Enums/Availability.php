<?php

namespace App\Enums;

/**
 * Platzstatus eines Termins, wie er auf Kurskarten angezeigt wird.
 */
enum Availability: string
{
    case Free = 'free';
    case AlmostFull = 'almost';
    case Waitlist = 'waitlist';
    case Full = 'full';

    public static function for(int $capacity, int $confirmed, int $waitlistCapacity, int $waitlisted): self
    {
        $free = max(0, $capacity - $confirmed);

        if ($free === 0) {
            return $waitlisted < $waitlistCapacity ? self::Waitlist : self::Full;
        }

        // "Fast voll": höchstens 20 % frei, mindestens aber ab 2 freien Plätzen.
        return $free <= max(2, (int) ceil($capacity * 0.2)) ? self::AlmostFull : self::Free;
    }

    public function label(): string
    {
        return (string) __('enums.availability.'.$this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Free => 'badge-free',
            self::AlmostFull => 'badge-almost',
            self::Waitlist, self::Full => 'badge-waitlist',
        };
    }
}
