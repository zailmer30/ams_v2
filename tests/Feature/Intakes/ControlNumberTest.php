<?php

use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use App\Models\Intake;
use App\Services\Intakes\ControlNumberGenerator;
use App\Services\Intakes\IntakeStatusService;

function controlNumberStatuses(): IntakeStatusService
{
    return app(IntakeStatusService::class);
}

it('formats control numbers as prefix-year-five-digit sequence', function () {
    $this->travelTo(now()->setDate(2026, 3, 1));

    $user = userWithPermissions(['intakes.submit']);
    $intake = Intake::factory()->draft()->create(['intake_type' => IntakeType::GuaranteeLetter]);

    expect($intake->control_number)->toBeNull();

    controlNumberStatuses()->submit($intake, $user);

    expect($intake->fresh()->control_number)->toBe('MED-2026-00001')
        ->and($intake->fresh()->status)->toBe(IntakeStatus::ForReview);
});

it('keeps a separate sequence per intake type', function () {
    $this->travelTo(now()->setDate(2026, 3, 1));

    $user = userWithPermissions(['intakes.submit']);
    $gl = Intake::factory()->draft()->create(['intake_type' => IntakeType::GuaranteeLetter]);
    $ca = Intake::factory()->draft()->create(['intake_type' => IntakeType::CashAdvance]);
    $cheque = Intake::factory()->draft()->create(['intake_type' => IntakeType::Cheque]);
    $glAgain = Intake::factory()->draft()->create(['intake_type' => IntakeType::GuaranteeLetter]);

    controlNumberStatuses()->submit($gl, $user);
    controlNumberStatuses()->submit($ca, $user);
    controlNumberStatuses()->submit($cheque, $user);
    controlNumberStatuses()->submit($glAgain, $user);

    expect($gl->fresh()->control_number)->toBe('MED-2026-00001')
        ->and($ca->fresh()->control_number)->toBe('CA-2026-00001')
        ->and($cheque->fresh()->control_number)->toBe('CHQ-2026-00001')
        ->and($glAgain->fresh()->control_number)->toBe('MED-2026-00002');
});

it('resets the sequence on year rollover', function () {
    $user = userWithPermissions(['intakes.submit']);

    $this->travelTo(now()->setDate(2026, 12, 31));
    $thisYear = Intake::factory()->draft()->create(['intake_type' => IntakeType::GuaranteeLetter]);
    controlNumberStatuses()->submit($thisYear, $user);

    $this->travelTo(now()->setDate(2027, 1, 1));
    $nextYear = Intake::factory()->draft()->create(['intake_type' => IntakeType::GuaranteeLetter]);
    controlNumberStatuses()->submit($nextYear, $user);

    expect($thisYear->fresh()->control_number)->toBe('MED-2026-00001')
        ->and($nextYear->fresh()->control_number)->toBe('MED-2027-00001');
});

it('does not assign a control number on draft save', function () {
    $intake = Intake::factory()->draft()->create(['intake_type' => IntakeType::GuaranteeLetter]);

    expect($intake->control_number)->toBeNull()
        ->and($intake->fresh()->control_number)->toBeNull();
});

it('keeps the control number when a returned intake is resubmitted', function () {
    $user = userWithPermissions(['intakes.submit', 'intakes.return']);
    $intake = Intake::factory()->draft()->create(['intake_type' => IntakeType::GuaranteeLetter]);

    $this->travelTo(now()->setDate(2026, 4, 1));
    controlNumberStatuses()->submit($intake, $user);

    $number = $intake->fresh()->control_number;

    controlNumberStatuses()->return($intake->fresh(), $user, 'Please attach the bill.');
    controlNumberStatuses()->submit($intake->fresh(), $user);

    expect($number)->toBe('MED-2026-00001')
        ->and($intake->fresh()->control_number)->toBe($number)
        ->and($intake->fresh()->status)->toBe(IntakeStatus::ForReview);
});

it('reads the format from a single config value', function () {
    config(['intakes.control_number_format' => '{prefix}/{year}/{sequence}']);

    $formatted = app(ControlNumberGenerator::class)->format(IntakeType::GuaranteeLetter, 2026, 7);

    expect($formatted)->toBe('MED/2026/00007');
});
