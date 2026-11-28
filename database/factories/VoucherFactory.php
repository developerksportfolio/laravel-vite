<?php

namespace Database\Factories;

use App\Enums\VoucherSource;
use App\Enums\VoucherStatus;
use App\Models\Voucher;
use App\Support\VoucherCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Voucher>
 */
class VoucherFactory extends Factory
{
    public function definition(): array
    {
        return [
            'value_cents' => 5000,
            'remaining_cents' => 5000,
            'status' => VoucherStatus::Requested,
            'source' => VoucherSource::Order,
            'buyer_name' => fake()->name(),
            'buyer_email' => fake()->safeEmail(),
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'status' => VoucherStatus::Active,
            'code' => VoucherCode::generate(),
            'activated_at' => now(),
            'valid_until' => today()->addYears(3)->endOfYear(),
        ]);
    }
}
