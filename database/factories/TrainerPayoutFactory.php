<?php

namespace Database\Factories;

use App\Models\Trainer;
use App\Models\TrainerPayout;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainerPayout>
 */
class TrainerPayoutFactory extends Factory
{
    public function definition(): array
    {
        return [
            'trainer_id' => Trainer::factory(),
            'paid_on' => today(),
            'amount_cents' => 10000,
            'method' => 'Überweisung',
        ];
    }
}
