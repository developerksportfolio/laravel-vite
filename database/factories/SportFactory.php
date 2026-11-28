<?php

namespace Database\Factories;

use App\Models\Sport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sport>
 */
class SportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Schwimmen', 'Fitness', 'Yoga', 'Tanz', 'Tennis', 'Pilates', 'Laufen', 'Klettern']),
            'sort_order' => 0,
        ];
    }
}
