<?php

use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use App\Exceptions\InvalidIntakeTransitionException;
use App\Models\Beneficiary;
use App\Models\FundSource;
use App\Models\Intake;
use App\Models\IntakeStatusHistory;
use App\Models\User;
use App\Services\Intakes\FundSourceTotals;
use App\Services\Intakes\IntakeStatusService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

/*
 * Phase 2 — intake status flow. HTTP action routes land in p3-intake-list;
 * these cases run against IntakeStatusService. Returned intakes re-enter
 * the flow by submit (Returned → For review). Remarks live on
 * intake_status_histories. Only Draft is soft-deleted.
 */

function amsStatusActor(array $permissions): User
{
    return userWithPermissions($permissions);
}

function amsIntakeStatuses(): IntakeStatusService
{
    return app(IntakeStatusService::class);
}

it('submits a draft intake to for review', function () {
    $user = amsStatusActor(['intakes.submit', 'intakes.view']);
    $intake = Intake::factory()->draft()->create();

    amsIntakeStatuses()->submit($intake, $user);

    expect($intake->fresh()->status)->toBe(IntakeStatus::ForReview);
});

it('approves an intake that is for review', function () {
    $user = amsStatusActor(['intakes.approve', 'intakes.view']);
    $intake = Intake::factory()->forReview()->create();

    amsIntakeStatuses()->approve($intake, $user);

    $fresh = $intake->fresh();

    expect($fresh?->status)->toBe(IntakeStatus::Approved)
        ->and($fresh?->approved_at)->not->toBeNull()
        ->and($fresh?->reviewed_by)->toBe($user->id);
});

it('releases an approved intake', function () {
    $user = amsStatusActor(['intakes.release', 'intakes.view']);
    $intake = Intake::factory()->approved()->create();

    amsIntakeStatuses()->release($intake, $user);

    expect($intake->fresh()->status)->toBe(IntakeStatus::Released);
});

it('returns a returnable intake when a remark is provided', function () {
    $user = amsStatusActor(['intakes.return', 'intakes.view']);
    $intake = Intake::factory()->forReview()->create();

    amsIntakeStatuses()->return($intake, $user, 'Supporting documents are incomplete.');

    expect($intake->fresh()->status)->toBe(IntakeStatus::Returned);

    $history = IntakeStatusHistory::query()->where('intake_id', $intake->id)->first();

    expect($history?->remark)->toBe('Supporting documents are incomplete.');
});

it('rejects a return without a remark and leaves the status unchanged', function () {
    $user = amsStatusActor(['intakes.return', 'intakes.view']);
    $intake = Intake::factory()->forReview()->create();
    $before = $intake->status;

    try {
        amsIntakeStatuses()->return($intake, $user, '');
        $this->fail('Expected a validation exception.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('remark');
    }

    expect($intake->fresh()->status)->toBe($before);
});

it('deletes a draft intake', function () {
    $user = amsStatusActor(['intakes.delete']);
    $intake = Intake::factory()->draft()->create();

    amsIntakeStatuses()->delete($intake, $user);

    $this->assertSoftDeleted($intake);
});

it('does not delete a non-draft intake even when the user has intakes.delete', function (string $state) {
    $user = amsStatusActor(['intakes.delete']);
    $intake = Intake::factory()->{$state}()->create();

    expect(fn () => amsIntakeStatuses()->delete($intake, $user))
        ->toThrow(AuthorizationException::class);

    $this->assertDatabaseHas('intakes', ['id' => $intake->id, 'deleted_at' => null]);
})->with([
    'forReview',
    'approved',
    'released',
    'returned',
]);

it('rejects illegal status jumps even when the caller has every intake permission', function () {
    $user = amsStatusActor([
        'intakes.view',
        'intakes.create',
        'intakes.edit',
        'intakes.delete',
        'intakes.submit',
        'intakes.approve',
        'intakes.return',
        'intakes.release',
    ]);

    $draft = Intake::factory()->draft()->create();

    expect(fn () => amsIntakeStatuses()->approve($draft, $user))
        ->toThrow(InvalidIntakeTransitionException::class);
    expect(fn () => amsIntakeStatuses()->release($draft, $user))
        ->toThrow(InvalidIntakeTransitionException::class);

    expect($draft->fresh()->status)->toBe(IntakeStatus::Draft);
});

it('counts yearly fund-source totals as approved plus released by approval year', function () {
    $this->travelTo(Carbon::parse('2026-06-15 12:00:00', 'UTC'));

    $alpha = FundSource::factory()->create(['title' => 'Alpha', 'code' => 'A-1']);
    $bravo = FundSource::factory()->create(['title' => 'Bravo', 'code' => 'B-1']);
    $charlie = FundSource::factory()->create(['title' => 'Charlie', 'code' => 'C-1']);

    Intake::factory()->approved()->create([
        'fund_source_id' => $alpha->id,
        'assistance_amount' => '100.00',
        'approved_at' => Carbon::parse('2026-02-01 00:00:00', 'UTC'),
    ]);
    Intake::factory()->released()->create([
        'fund_source_id' => $alpha->id,
        'assistance_amount' => '50.50',
        'approved_at' => Carbon::parse('2026-03-01 00:00:00', 'UTC'),
    ]);
    Intake::factory()->approved()->create([
        'fund_source_id' => $bravo->id,
        'assistance_amount' => '200.00',
        'approved_at' => Carbon::parse('2026-04-01 00:00:00', 'UTC'),
    ]);
    Intake::factory()->draft()->create([
        'fund_source_id' => $alpha->id,
        'assistance_amount' => '999.00',
    ]);
    Intake::factory()->forReview()->create([
        'fund_source_id' => $bravo->id,
        'assistance_amount' => '999.00',
    ]);
    Intake::factory()->returned()->create([
        'fund_source_id' => $charlie->id,
        'assistance_amount' => '999.00',
    ]);
    Intake::factory()->approved()->create([
        'fund_source_id' => $alpha->id,
        'assistance_amount' => '12.00',
        'created_at' => Carbon::parse('2026-01-01 00:00:00', 'UTC'),
        'approved_at' => Carbon::parse('2025-12-01 00:00:00', 'UTC'),
    ]);

    $totals = app(FundSourceTotals::class)->forYear(2026);
    $items = collect($totals['items'])->keyBy('name');

    expect($totals['year'])->toBe(2026)
        ->and($totals['total'])->toBe('350.50')
        ->and($items['Alpha']['amount'])->toBe('150.50')
        ->and($items['Bravo']['amount'])->toBe('200.00')
        ->and($items['Charlie']['amount'])->toBe('0.00');
});

it('assigns a unique per-type prefixed control number', function () {
    // Planner’s proposed default, pending Elmer’s ok: per-type prefix series,
    // unique, e.g. MED-2026-00001. The old generator increments per
    // intake_type without a type prefix (app/Models/GeneralIntake.php) and can
    // collide across GL, CA, and Cheque. v2 must not. Assigned on submit,
    // not on draft save. HTTP submit route is p3-intake-list.
    $this->travelTo(now()->setDate(2026, 6, 15));

    $user = amsStatusActor(['intakes.submit']);
    $first = Intake::factory()->draft()->create(['intake_type' => IntakeType::GuaranteeLetter]);
    $second = Intake::factory()->draft()->create(['intake_type' => IntakeType::GuaranteeLetter]);

    amsIntakeStatuses()->submit($first, $user);
    amsIntakeStatuses()->submit($second, $user);

    expect($first->fresh()->control_number)->toMatch('/^[A-Z]+-\d{4}-\d{5}$/')
        ->and($first->fresh()->control_number)->toBe('MED-2026-00001')
        ->and($second->fresh()->control_number)->toBe('MED-2026-00002')
        ->and($second->fresh()->control_number)->not->toBe($first->fresh()->control_number);
});

it('stores amounts as decimal 12,2 and persists beneficiary_earnings', function () {
    // v2 column is beneficiary_earnings on beneficiaries (the old schema used
    // beneficiary_earning on the intake row while the form posted
    // beneficiary_earnings). assistance_amount and earnings are decimal(12,2).
    $beneficiary = Beneficiary::factory()->create([
        'beneficiary_earnings' => '8000.00',
    ]);

    $intake = Intake::factory()->create([
        'assistance_amount' => '1500.50',
        'beneficiary_id' => $beneficiary->id,
    ]);

    expect($intake->fresh()->assistance_amount)->toEqual('1500.50');
    expect($intake->fresh()->beneficiary->beneficiary_earnings)->toEqual('8000.00');
});
