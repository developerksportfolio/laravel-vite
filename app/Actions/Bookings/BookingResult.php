<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use App\Models\Participant;

final class BookingResult
{
    /**
     * @param  list<Booking>  $confirmed
     * @param  list<Booking>  $waitlisted
     * @param  list<Participant>  $alreadyBooked
     * @param  list<Participant>  $rejected
     */
    public function __construct(
        public array $confirmed = [],
        public array $waitlisted = [],
        public array $alreadyBooked = [],
        public array $rejected = [],
    ) {}

    /**
     * Nichts Neues gebucht (weder bestätigt noch Warteliste).
     */
    public function isEmpty(): bool
    {
        return $this->confirmed === [] && $this->waitlisted === [];
    }
}
