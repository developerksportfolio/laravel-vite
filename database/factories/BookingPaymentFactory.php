<?php

namespace Database\Factories;

use App\Enums\PaymentType;
use App\Models\Booking;
use App\Models\BookingPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingPayment>
 */
class BookingPaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'type' => PaymentType::Payment,
            'amount_cents' => 5000,
            'method' => 'Bar',
            'booked_on' => today(),
        ];
    }
}
