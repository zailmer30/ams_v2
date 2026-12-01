<?php

namespace Database\Factories;

use App\Models\Barangay;
use App\Models\Beneficiary;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Beneficiary>
 */
class BeneficiaryFactory extends Factory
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
            'relationship' => fake()->randomElement([
                'spouse',
                'child',
                'sibling',
                'parent',
                'friend',
                'relative',
                'cousin',
                'grandparent',
                'grandchild',
                'other',
            ]),
            'beneficiary_earnings' => '1234.50',
        ];
    }
}
