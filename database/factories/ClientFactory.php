<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'last_name' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'middle_name' => fake()->optional()->lastName(),
            'suffix' => fake()->optional()->randomElement(['Jr.', 'Sr.', 'I', 'II', 'III', 'IV']),
            'barangay_id' => Barangay::factory(),
            'street' => fake()->streetAddress(),
            'contact_number' => '09'.fake()->numerify('#########'),
            'birthdate' => fake()->dateTimeBetween('-70 years', '-18 years')->format('Y-m-d'),
            'civil_status' => fake()->randomElement(['single', 'married', 'widowed', 'divorced', 'separated']),
            'gender' => fake()->randomElement(['male', 'female']),
            'occupation' => fake()->jobTitle(),
            'earning' => '1234.50',
        ];
    }
}
