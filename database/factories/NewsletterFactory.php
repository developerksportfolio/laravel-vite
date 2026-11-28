<?php

namespace Database\Factories;

use App\Models\Newsletter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Newsletter>
 */
class NewsletterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'subject' => 'Neues vom Kursplatz',
            'body' => '<p>Neue Kurse sind online.</p>',
        ];
    }
}
