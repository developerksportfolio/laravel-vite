<?php

namespace Database\Factories;

use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterSubscriber>
 */
class NewsletterSubscriberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->firstName(),
            'token' => NewsletterSubscriber::newToken(),
            'confirmation_sent_at' => now(),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(['confirmed_at' => now(), 'confirmed_ip' => '127.0.0.1']);
    }
}
