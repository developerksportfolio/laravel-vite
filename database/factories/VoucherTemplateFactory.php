<?php

namespace Database\Factories;

use App\Models\VoucherTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VoucherTemplate>
 */
class VoucherTemplateFactory extends Factory
{
    public function definition(): array
    {
        $title = 'Gutschein '.fake()->unique()->word();

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => '<p>Ein Geschenk, das bewegt.</p>',
            'values' => [2500, 5000, 10000],
            'is_published' => true,
        ];
    }
}
