<?php

namespace Database\Factories;

use App\Models\FamilyMember;
use App\Models\Intake;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FamilyMember>
 */
class FamilyMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'intake_id' => Intake::factory(),
            'name' => fake()->name(),
            'gender' => fake()->randomElement(['male', 'female']),
            'civil_status' => fake()->randomElement(['single', 'married', 'widowed', 'divorced', 'separated']),
            'relationship' => fake()->randomElement(['spouse', 'child', 'parent', 'sibling']),
            'education' => fake()->randomElement([
                'no formal education',
                'elementary',
                'high school',
                'vocational',
                'college',
                'graduate studies',
            ]),
            'occupation' => fake()->jobTitle(),
            'income' => '1234.50',
        ];
    }
}
