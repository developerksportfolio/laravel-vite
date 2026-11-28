<?php

namespace Database\Factories;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CourseDate;
use App\Models\Participant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_date_id' => CourseDate::factory(),
            'participant_id' => Participant::factory(),
            'status' => BookingStatus::Confirmed,
            'source' => BookingSource::Online,
            'terms_accepted_at' => now(),
            'price_cents' => fn (array $attributes) => CourseDate::find($attributes['course_date_id'])?->price_cents,
        ];
    }

    public function waitlist(int $position = 1): static
    {
        return $this->state(['status' => BookingStatus::Waitlist, 'waitlist_position' => $position]);
    }
}
