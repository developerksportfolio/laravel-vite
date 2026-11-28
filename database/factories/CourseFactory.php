<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'title' => ucfirst(fake()->unique()->words(3, true)),
            'summary' => fake()->sentence(),
            'description' => '<p>'.fake()->paragraph().'</p>',
            'age_group' => fake()->randomElement(['4–6 Jahre', '7–10 Jahre', 'Erwachsene']),
            'duration' => fake()->randomElement(['8 Einheiten à 45 Minuten', '10 Einheiten à 60 Minuten']),
            'is_published' => true,
        ];
    }
}
