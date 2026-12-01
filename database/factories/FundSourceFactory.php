<?php

namespace Database\Factories;

use App\Models\FundSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FundSource>
 */
class FundSourceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = strtoupper(fake()->unique()->bothify('FS-###'));

        return [
            'title' => fake()->unique()->words(3, true),
            'code' => $code,
            'is_active' => true,
        ];
    }
}
