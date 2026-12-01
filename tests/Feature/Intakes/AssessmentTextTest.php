<?php

use App\Models\Assistance;
use App\Models\Beneficiary;
use App\Models\Client;
use App\Models\Intake;
use App\Models\Payee;
use App\Services\Intakes\AssessmentText;
use Illuminate\Support\Number;

function assessmentText(): AssessmentText
{
    return app(AssessmentText::class);
}

function assessmentIntake(array $overrides = []): Intake
{
    $assistance = $overrides['assistance'] ?? Assistance::factory()->create([
        'description' => 'hospital',
        'problem_presented' => 'The client is in need of assistance for $gender $relationship amounting to $bill.',
    ]);
    unset($overrides['assistance']);

    $intake = Intake::factory()->create([
        'assistance_id' => $assistance->id,
        ...$overrides,
    ]);
    $intake->load(['client', 'beneficiary', 'assistance', 'payee']);

    return $intake;
}

it('expands male gender to the old possessive his', function () {
    $intake = assessmentIntake([
        'client_id' => Client::factory()->create(['gender' => 'male']),
        'beneficiary_id' => null,
        'assistance_amount' => '100.00',
    ]);

    expect(assessmentText()->forIntake($intake))->toContain('for his self');
});

it('expands female gender to the old possessive her', function () {
    $intake = assessmentIntake([
        'client_id' => Client::factory()->create(['gender' => 'female']),
        'beneficiary_id' => null,
        'assistance_amount' => '100.00',
    ]);

    expect(assessmentText()->forIntake($intake))->toContain('for her self');
});

it('uses self wording when the client is the beneficiary', function () {
    $intake = assessmentIntake([
        'client_id' => Client::factory()->create(['gender' => 'male']),
        'beneficiary_id' => null,
        'assistance_amount' => '100.00',
    ]);

    expect(assessmentText()->forIntake($intake))->toContain('his self');
});

it('expands the beneficiary relationship when the assistance is for someone else', function () {
    $beneficiary = Beneficiary::factory()->create([
        'gender' => 'female',
        'relationship' => 'spouse',
    ]);

    $intake = assessmentIntake([
        'client_id' => Client::factory()->create(['gender' => 'male']),
        'beneficiary_id' => $beneficiary->id,
        'assistance_amount' => '100.00',
    ]);

    expect(assessmentText()->forIntake($intake))->toContain('for her spouse');
});

it('formats the bill with thousands and cents like Number::currency PHP', function () {
    $intake = assessmentIntake([
        'client_id' => Client::factory()->create(['gender' => 'male']),
        'beneficiary_id' => null,
        'assistance_amount' => '12345.50',
        'details' => ['bill' => '12345.50'],
    ]);

    $formatted = Number::currency(12345.50, 'PHP');

    expect($formatted)->toBe('₱12,345.50')
        ->and(assessmentText()->forIntake($intake))->toBe(
            'The client is in need of assistance for his self amounting to ₱12,345.50.',
        );
});

it('formats a cents-only bill with two decimal places', function () {
    $intake = assessmentIntake([
        'client_id' => Client::factory()->create(['gender' => 'female']),
        'beneficiary_id' => null,
        'assistance_amount' => '0.50',
        'details' => ['bill' => 0.50],
    ]);

    expect(assessmentText()->forIntake($intake))->toContain('₱0.50');
});

it('replaces the medicine |or| marker for a self beneficiary', function () {
    $assistance = Assistance::factory()->create([
        'description' => 'medicine',
        'problem_presented' => 'The client is in need of medical assistance |or| due to $illness.',
    ]);

    $intake = assessmentIntake([
        'assistance' => $assistance,
        'client_id' => Client::factory()->create(['gender' => 'male']),
        'beneficiary_id' => null,
        'details' => ['illness' => 'hypertension'],
    ]);

    expect(assessmentText()->forIntake($intake))->toBe(
        'The client is in need of medical assistance for his maintenance due to hypertension.',
    );
});

it('replaces the medicine |or| marker for another relationship', function () {
    $assistance = Assistance::factory()->create([
        'description' => 'medicine',
        'problem_presented' => 'The client is in need of medical assistance |or| due to $illness.',
    ]);
    $beneficiary = Beneficiary::factory()->create([
        'gender' => 'female',
        'relationship' => 'parent',
    ]);

    $intake = assessmentIntake([
        'assistance' => $assistance,
        'client_id' => Client::factory()->create(['gender' => 'male']),
        'beneficiary_id' => $beneficiary->id,
        'details' => ['illness' => 'diabetes'],
    ]);

    expect(assessmentText()->forIntake($intake))->toBe(
        'The client is in need of medical assistance for the maintenance of her parent due to diabetes.',
    );
});

it('matches the hospital seeder paragraph for a documented full sample', function () {
    $assistance = Assistance::factory()->create([
        'description' => 'hospital',
        'problem_presented' => 'The client is in need of financial/medical assistance for the payment of the Hospital Bill for $gender $relationship. Patient is admitted at $location due to $illness. The Family’s source of income is not enough to pay the remaining bill amounting to $bill.',
    ]);
    $payee = Payee::factory()->create([
        'name' => 'Davao Regional Medical Center',
        'payee_type' => 'hospital',
    ]);
    $beneficiary = Beneficiary::factory()->create([
        'gender' => 'male',
        'relationship' => 'child',
    ]);

    $intake = assessmentIntake([
        'assistance' => $assistance,
        'client_id' => Client::factory()->create(['gender' => 'female']),
        'beneficiary_id' => $beneficiary->id,
        'payee_id' => $payee->id,
        'assistance_amount' => '1500.00',
        'details' => [
            'illness' => 'pneumonia',
            'bill' => '12345.00',
        ],
    ]);

    expect(assessmentText()->forIntake($intake))->toBe(
        'The client is in need of financial/medical assistance for the payment of the Hospital Bill for his child. Patient is admitted at Davao Regional Medical Center due to pneumonia. The Family’s source of income is not enough to pay the remaining bill amounting to ₱12,345.00.',
    );
});
