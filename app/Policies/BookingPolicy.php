<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $booking->participant->user_id === $user->id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->view($user, $booking) && $booking->isCancellableOnline();
    }
}
