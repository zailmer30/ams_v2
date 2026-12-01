<?php

use App\Models\Intake;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Phase 2 — intake status flow. The old AMS snapshot has no status column
 * (see PARITY_REFERENCE.md). Expected v2 transitions:
 *
 *   Draft → For review  (intakes.submit)
 *   For review → Approved  (intakes.approve)
 *   Approved → Released  (intakes.release)
 *   Return (intakes.return) requires a remark
 *   Only Draft may be deleted (intakes.delete)
 *
 * Helpers such as Intake::factory() and status constants are placeholders
 * until the schema exists. Remove ->todo() in the same PR that lands the flow.
 */

function amsStatusActor(array $permissions): User
{
    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

it('submits a draft intake to for review', function () {
    $user = amsStatusActor(['intakes.submit', 'intakes.view']);
    $intake = Intake::factory()->draft()->create();

    $this->actingAs($user)
        ->post("/intakes/{$intake->id}/submit")
        ->assertSuccessful();

    expect($intake->fresh()->status)->toBe('for_review');
})->todo('Phase 2: intake model, status column, and submit route are not built yet.');

it('approves an intake that is for review', function () {
    $user = amsStatusActor(['intakes.approve', 'intakes.view']);
    $intake = Intake::factory()->forReview()->create();

    $this->actingAs($user)
        ->post("/intakes/{$intake->id}/approve")
        ->assertSuccessful();

    expect($intake->fresh()->status)->toBe('approved');
})->todo('Phase 2: approve route and approved_at (used by fund totals) are not built yet.');

it('releases an approved intake', function () {
    $user = amsStatusActor(['intakes.release', 'intakes.view']);
    $intake = Intake::factory()->approved()->create();

    $this->actingAs($user)
        ->post("/intakes/{$intake->id}/release")
        ->assertSuccessful();

    expect($intake->fresh()->status)->toBe('released');
})->todo('Phase 2: release route is not built yet.');

it('returns a returnable intake when a remark is provided', function () {
    $user = amsStatusActor(['intakes.return', 'intakes.view']);
    $intake = Intake::factory()->forReview()->create();

    $this->actingAs($user)
        ->post("/intakes/{$intake->id}/return", [
            'remark' => 'Supporting documents are incomplete.',
        ])
        ->assertSuccessful();

    expect($intake->fresh()->status)->toBe('returned');
    expect($intake->fresh()->return_remark)->toBe('Supporting documents are incomplete.');
})->todo('Phase 2: confirm the implemented return target status (Returned vs Draft) and the remark column name, then remove todo.');

it('rejects a return without a remark and leaves the status unchanged', function () {
    $user = amsStatusActor(['intakes.return', 'intakes.view']);
    $intake = Intake::factory()->forReview()->create();
    $before = $intake->status;

    $this->actingAs($user)
        ->post("/intakes/{$intake->id}/return", [
            'remark' => '',
        ])
        ->assertSessionHasErrors('remark');

    expect($intake->fresh()->status)->toBe($before);
})->todo('Phase 2: Return requires a remark (PERMISSION_MATRIX.md).');

it('deletes a draft intake', function () {
    $user = amsStatusActor(['intakes.delete']);
    $intake = Intake::factory()->draft()->create();

    $this->actingAs($user)
        ->delete("/intakes/{$intake->id}")
        ->assertSuccessful();

    $this->assertDatabaseMissing('intakes', ['id' => $intake->id]);
})->todo('Phase 2: confirm the table name (intakes vs general_intakes) when the schema lands.');

it('does not delete a non-draft intake even when the user has intakes.delete', function (string $state) {
    $user = amsStatusActor(['intakes.delete']);
    $intake = Intake::factory()->{$state}()->create();

    $this->actingAs($user)
        ->delete("/intakes/{$intake->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('intakes', ['id' => $intake->id]);
})->with([
    'forReview',
    'approved',
    'released',
    'returned',
])->todo('Phase 2: only Draft intakes can be deleted.');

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

    $this->actingAs($user)->post("/intakes/{$draft->id}/approve")->assertForbidden();
    $this->actingAs($user)->post("/intakes/{$draft->id}/release")->assertForbidden();

    expect($draft->fresh()->status)->toBe('draft');
})->todo('Phase 2: illegal transitions must fail even for a fully privileged user.');

it('counts yearly fund-source totals as approved plus released by approval year', function () {
    // Planner’s proposed default, pending Elmer’s ok (TEST_PLAN.md):
    // Approved + Released, keyed by approval year. Draft, For review, and
    // Returned must not be counted. Do not copy the old widget, which sums
    // every row by created_at. Amounts are decimal(12,2).
    expect(true)->toBeTrue();
})->todo('Phase 2: implement when the fund-total query exists. Planner default (pending Elmer’s ok): Approved + Released by approval year.');

it('assigns a unique per-type prefixed control number', function () {
    // Planner’s proposed default, pending Elmer’s ok: per-type prefix series,
    // unique, e.g. MED-2026-00001. The old generator increments per
    // intake_type without a type prefix (app/Models/GeneralIntake.php) and can
    // collide across GL, CA, and Cheque. v2 must not.
    $first = Intake::factory()->create();
    $second = Intake::factory()->create();

    expect($first->control_number)->toMatch('/^[A-Z]+-\d{4}-\d{5}$/');
    expect($second->control_number)->not->toBe($first->control_number);
})->todo('Phase 2: Planner default (pending Elmer’s ok) is PREFIX-YEAR-#####, e.g. MED-2026-00001, unique across types. Confirm the official prefix list when Elmer signs off.');

it('stores amounts as decimal 12,2 and persists beneficiary_earnings', function () {
    $user = amsStatusActor(['intakes.create', 'intakes.view']);

    // v2 column is beneficiary_earnings (the old schema used beneficiary_earning
    // while the form posted beneficiary_earnings). assistance_amount and
    // earnings are decimal(12,2), not strings.
    $intake = Intake::factory()->create([
        'assistance_amount' => '1500.50',
        'beneficiary_earnings' => '8000.00',
    ]);

    expect($intake->fresh()->assistance_amount)->toEqual('1500.50');
    expect($intake->fresh()->beneficiary_earnings)->toEqual('8000.00');
})->todo('Phase 2: assert decimal(12,2) columns and the beneficiary_earnings field name once the schema lands.');
