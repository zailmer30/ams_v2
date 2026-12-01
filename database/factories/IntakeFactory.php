<?php

namespace Database\Factories;

use App\Enums\IntakeSource;
use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use App\Models\Assistance;
use App\Models\Barangay;
use App\Models\Client;
use App\Models\FundSource;
use App\Models\Intake;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Intake>
 */
class IntakeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'control_number' => null,
            'intake_type' => fake()->randomElement(IntakeType::cases()),
            'intake_source' => fake()->randomElement(IntakeSource::cases()),
            'client_id' => Client::factory(),
            'beneficiary_id' => null,
            'assistance_id' => Assistance::factory(),
            'fund_source_id' => FundSource::factory(),
            'payee_id' => null,
            'barangay_id' => Barangay::factory(),
            'assistance_amount' => '1234.50',
            'status' => IntakeStatus::Draft,
            'approved_at' => null,
            'material_assistance' => null,
            'psychosocial_support' => null,
            'referral' => null,
            'disability' => null,
            'sub_category' => null,
            'intake_record' => ['sheet'],
            'details' => null,
            'processed_by' => User::factory(),
            'reviewed_by' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => IntakeStatus::Draft,
            'control_number' => null,
            'approved_at' => null,
        ]);
    }

    public function forReview(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => IntakeStatus::ForReview,
            'control_number' => $this->uniqueControlNumber($attributes),
            'approved_at' => null,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => IntakeStatus::Approved,
            'control_number' => $this->uniqueControlNumber($attributes),
            'approved_at' => now(),
            'reviewed_by' => User::factory(),
        ]);
    }

    public function released(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => IntakeStatus::Released,
            'control_number' => $this->uniqueControlNumber($attributes),
            'approved_at' => now(),
            'reviewed_by' => User::factory(),
        ]);
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => IntakeStatus::Returned,
            'control_number' => $this->uniqueControlNumber($attributes),
            'approved_at' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function uniqueControlNumber(array $attributes): string
    {
        $type = $attributes['intake_type'] ?? IntakeType::GuaranteeLetter;
        $prefix = $type instanceof IntakeType ? $type->value : (string) $type;

        return $prefix.'-'.now()->format('Y').'-'.fake()->unique()->numerify('#####');
    }
}
