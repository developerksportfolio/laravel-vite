<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseDate>
 */
class CourseDateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'location_id' => Location::factory(),
            'starts_on' => fake()->dateTimeBetween('+1 week', '+8 weeks')->format('Y-m-d'),
            'weekday' => fake()->numberBetween(1, 6),
            'time_from' => '16:00',
            'time_to' => '17:00',
            'price_cents' => fake()->numberBetween(49, 149) * 100,
            'capacity' => fake()->numberBetween(8, 14),
            'waitlist_capacity' => 5,
            'is_bookable_online' => true,
        ];
    }
}
