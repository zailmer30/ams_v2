<?php

namespace Database\Factories;

use App\Enums\IntakeStatus;
use App\Models\Intake;
use App\Models\IntakeStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IntakeStatusHistory>
 */
class IntakeStatusHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'intake_id' => Intake::factory(),
            'from_status' => IntakeStatus::Draft,
            'to_status' => IntakeStatus::ForReview,
            'changed_by' => User::factory(),
            'remark' => null,
        ];
    }
}
