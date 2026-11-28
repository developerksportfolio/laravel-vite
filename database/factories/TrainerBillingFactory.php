<?php

namespace Database\Factories;

use App\Enums\BillingStatus;
use App\Models\Trainer;
use App\Models\TrainerBilling;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainerBilling>
 */
class TrainerBillingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'trainer_id' => Trainer::factory(),
            'course_date_id' => null,
            'period' => now()->format('Y-m'),
            'units' => 8,
            'hours_per_unit' => '1.00',
            'hourly_wage_cents' => 2500,
            'value_factor' => '1.00',
            'amount_cents' => 20000,
            'status' => BillingStatus::Draft,
        ];
    }
}
