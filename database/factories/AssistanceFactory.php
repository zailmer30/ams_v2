<?php

namespace Database\Factories;

use App\Models\Assistance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assistance>
 */
class AssistanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = fake()->unique()->slug(2);

        return [
            'name' => fake()->unique()->sentence(2),
            'slug' => $slug,
            'description' => fake()->randomElement([
                'hospital',
                'medicine',
                'laboratories',
                'dialysis',
                'burial',
                'fire',
                'disaster',
            ]),
            'problem_presented' => 'The client is in need of assistance for $gender $relationship amounting to $bill.',
            'is_active' => true,
        ];
    }
}
