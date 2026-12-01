<?php

namespace Database\Factories;

use App\Models\Payee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payee>
 */
class PayeeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'title' => fake()->optional()->lexify('???'),
            'address' => fake()->address(),
            'signatory_name' => fake()->name(),
            'signatory_designation' => fake()->jobTitle(),
            'payee_type' => fake()->randomElement(['hospital', 'burial']),
            'is_active' => true,
        ];
    }
}
