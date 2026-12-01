<?php

use App\Enums\IntakeStatus;
use App\Exceptions\InvalidIntakeTransitionException;
use App\Models\AuditLog;
use App\Models\Intake;
use App\Models\IntakeStatusHistory;
use App\Services\Intakes\IntakeStatusService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

function intakeStatusService(): IntakeStatusService
{
    return app(IntakeStatusService::class);
}

it('submits a draft intake to for review and writes one history row and one audit row', function () {
    $user = userWithPermissions(['intakes.submit']);
    $intake = Intake::factory()->draft()->create();

    $result = intakeStatusService()->submit($intake, $user);

    expect($result->status)->toBe(IntakeStatus::ForReview)
        ->and($intake->fresh()->status)->toBe(IntakeStatus::ForReview);

    expect(IntakeStatusHistory::query()->where('intake_id', $intake->id)->count())->toBe(1);
    expect(AuditLog::query()->where('action', 'intake.submitted')->count())->toBe(1);

    $history = IntakeStatusHistory::query()->where('intake_id', $intake->id)->first();
    $audit = AuditLog::query()->where('action', 'intake.submitted')->first();

    expect($history?->from_status)->toBe(IntakeStatus::Draft)
        ->and($history?->to_status)->toBe(IntakeStatus::ForReview)
        ->and($history?->changed_by)->toBe($user->id)
        ->and($audit?->actor_id)->toBe($user->id)
        ->and($audit?->subject_id)->toBe($intake->id);
});

it('denies submit without intakes.submit', function () {
    $user = userWithPermissions(['intakes.view']);
    $intake = Intake::factory()->draft()->create();

    expect(fn () => intakeStatusService()->submit($intake, $user))
        ->toThrow(AuthorizationException::class);

    expect($intake->fresh()->status)->toBe(IntakeStatus::Draft)
        ->and(IntakeStatusHistory::query()->count())->toBe(0)
        ->and(AuditLog::query()->count())->toBe(0);
});

it('approves a for-review intake, sets approved_at and reviewed_by, and writes history and audit', function () {
    $this->freezeTime();

    $user = userWithPermissions(['intakes.approve']);
    $intake = Intake::factory()->forReview()->create();

    intakeStatusService()->approve($intake, $user);

    $fresh = $intake->fresh();

    expect($fresh?->status)->toBe(IntakeStatus::Approved)
        ->and($fresh?->approved_at)->not->toBeNull()
        ->and($fresh?->approved_at?->timestamp)->toBe(now()->timestamp)
        ->and($fresh?->reviewed_by)->toBe($user->id);

    expect(IntakeStatusHistory::query()->where('intake_id', $intake->id)->count())->toBe(1);
    expect(AuditLog::query()->where('action', 'intake.approved')->where('actor_id', $user->id)->count())->toBe(1);
});

it('denies approve without intakes.approve', function () {
    $user = userWithPermissions(['intakes.submit']);
    $intake = Intake::factory()->forReview()->create();

    expect(fn () => intakeStatusService()->approve($intake, $user))
        ->toThrow(AuthorizationException::class);

    expect($intake->fresh()->status)->toBe(IntakeStatus::ForReview);
});

it('releases an approved intake and writes history and audit', function () {
    $user = userWithPermissions(['intakes.release']);
    $intake = Intake::factory()->approved()->create();

    intakeStatusService()->release($intake, $user);

    expect($intake->fresh()->status)->toBe(IntakeStatus::Released);
    expect(IntakeStatusHistory::query()->where('intake_id', $intake->id)->count())->toBe(1);
    expect(AuditLog::query()->where('action', 'intake.released')->count())->toBe(1);
});

it('denies release without intakes.release', function () {
    $user = userWithPermissions(['intakes.approve']);
    $intake = Intake::factory()->approved()->create();

    expect(fn () => intakeStatusService()->release($intake, $user))
        ->toThrow(AuthorizationException::class);

    expect($intake->fresh()->status)->toBe(IntakeStatus::Approved);
});

it('returns a for-review intake with a remark', function () {
    $user = userWithPermissions(['intakes.return']);
    $intake = Intake::factory()->forReview()->create();

    intakeStatusService()->return($intake, $user, '  Supporting documents are incomplete.  ');

    $fresh = $intake->fresh();
    $history = IntakeStatusHistory::query()->where('intake_id', $intake->id)->first();

    expect($fresh?->status)->toBe(IntakeStatus::Returned)
        ->and($history?->remark)->toBe('Supporting documents are incomplete.')
        ->and($history?->from_status)->toBe(IntakeStatus::ForReview)
        ->and($history?->to_status)->toBe(IntakeStatus::Returned);

    expect(AuditLog::query()->where('action', 'intake.returned')->count())->toBe(1);
});

it('returns an approved intake with a remark and clears approval fields', function () {
    $user = userWithPermissions(['intakes.return']);
    $intake = Intake::factory()->approved()->create();

    intakeStatusService()->return($intake, $user, 'Amount exceeds the cap.');

    $fresh = $intake->fresh();

    expect($fresh?->status)->toBe(IntakeStatus::Returned)
        ->and($fresh?->approved_at)->toBeNull()
        ->and($fresh?->reviewed_by)->toBeNull();

    expect(IntakeStatusHistory::query()->where('intake_id', $intake->id)->count())->toBe(1);
    expect(AuditLog::query()->where('action', 'intake.returned')->count())->toBe(1);
});

it('denies return without intakes.return', function () {
    $user = userWithPermissions(['intakes.approve']);
    $intake = Intake::factory()->forReview()->create();

    expect(fn () => intakeStatusService()->return($intake, $user, 'Missing papers.'))
        ->toThrow(AuthorizationException::class);

    expect($intake->fresh()->status)->toBe(IntakeStatus::ForReview);
});

it('rejects a return without a remark and leaves the status unchanged', function () {
    $user = userWithPermissions(['intakes.return']);
    $intake = Intake::factory()->forReview()->create();

    try {
        intakeStatusService()->return($intake, $user, '   ');
        $this->fail('Expected a validation exception.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('remark');
    }

    expect($intake->fresh()->status)->toBe(IntakeStatus::ForReview)
        ->and(IntakeStatusHistory::query()->count())->toBe(0)
        ->and(AuditLog::query()->count())->toBe(0);
});

it('rejects returning a released intake even with intakes.return', function () {
    $user = userWithPermissions(['intakes.return']);
    $intake = Intake::factory()->released()->create();

    expect(fn () => intakeStatusService()->return($intake, $user, 'Please undo release.'))
        ->toThrow(InvalidIntakeTransitionException::class);

    expect($intake->fresh()->status)->toBe(IntakeStatus::Released)
        ->and(IntakeStatusHistory::query()->count())->toBe(0)
        ->and(AuditLog::query()->count())->toBe(0);
});

it('resubmits a returned intake to for review', function () {
    $user = userWithPermissions(['intakes.submit']);
    $intake = Intake::factory()->returned()->create();

    intakeStatusService()->submit($intake, $user);

    expect($intake->fresh()->status)->toBe(IntakeStatus::ForReview);

    $history = IntakeStatusHistory::query()->where('intake_id', $intake->id)->first();

    expect($history?->from_status)->toBe(IntakeStatus::Returned)
        ->and($history?->to_status)->toBe(IntakeStatus::ForReview);
});

it('rejects illegal status jumps even when the caller has every intake permission', function () {
    $user = userWithPermissions([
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

    expect(fn () => intakeStatusService()->approve($draft, $user))
        ->toThrow(InvalidIntakeTransitionException::class);
    expect(fn () => intakeStatusService()->release($draft, $user))
        ->toThrow(InvalidIntakeTransitionException::class);

    expect($draft->fresh()->status)->toBe(IntakeStatus::Draft)
        ->and(IntakeStatusHistory::query()->count())->toBe(0)
        ->and(AuditLog::query()->count())->toBe(0);
});

it('soft-deletes a draft intake and writes one history row and one audit row', function () {
    $user = userWithPermissions(['intakes.delete']);
    $intake = Intake::factory()->draft()->create();

    intakeStatusService()->delete($intake, $user);

    $this->assertSoftDeleted($intake);

    expect(IntakeStatusHistory::query()->where('intake_id', $intake->id)->count())->toBe(1);
    expect(AuditLog::query()->where('action', 'intake.deleted')->where('actor_id', $user->id)->count())->toBe(1);
});

it('denies delete without intakes.delete', function () {
    $user = userWithPermissions(['intakes.view']);
    $intake = Intake::factory()->draft()->create();

    expect(fn () => intakeStatusService()->delete($intake, $user))
        ->toThrow(AuthorizationException::class);

    expect($intake->fresh())->not->toBeNull()
        ->and($intake->fresh()?->deleted_at)->toBeNull();
});

it('does not delete a non-draft intake even when the user has intakes.delete', function (string $state) {
    $user = userWithPermissions(['intakes.delete']);
    $intake = Intake::factory()->{$state}()->create();

    expect(fn () => intakeStatusService()->delete($intake, $user))
        ->toThrow(AuthorizationException::class);

    expect($intake->fresh())->not->toBeNull()
        ->and($intake->fresh()?->deleted_at)->toBeNull();
})->with([
    'forReview',
    'approved',
    'released',
    'returned',
]);

it('does not let super admin delete a non-draft intake', function () {
    $admin = superAdmin();
    $intake = Intake::factory()->approved()->create();

    expect($admin->can('intakes.delete'))->toBeTrue()
        ->and($admin->can('delete', $intake))->toBeFalse();

    expect(fn () => intakeStatusService()->delete($intake, $admin))
        ->toThrow(AuthorizationException::class);

    expect($intake->fresh())->not->toBeNull()
        ->and($intake->fresh()?->deleted_at)->toBeNull();
});

it('lets super admin delete a draft intake', function () {
    $admin = superAdmin();
    $intake = Intake::factory()->draft()->create();

    intakeStatusService()->delete($intake, $admin);

    $this->assertSoftDeleted($intake);
});

it('records a post-release correction without changing status', function () {
    $user = userWithPermissions(['intakes.edit']);
    $intake = Intake::factory()->released()->create();

    $result = intakeStatusService()->recordPostReleaseCorrection($intake, $user, 'Payee name spelling.');

    expect($result->status)->toBe(IntakeStatus::Released)
        ->and($intake->fresh()->status)->toBe(IntakeStatus::Released);

    expect(IntakeStatusHistory::query()->count())->toBe(0);
    expect(AuditLog::query()->where('action', 'intake.corrected_after_release')->count())->toBe(1);

    $audit = AuditLog::query()->where('action', 'intake.corrected_after_release')->first();

    expect($audit?->actor_id)->toBe($user->id)
        ->and($audit?->after['remark'] ?? null)->toBe('Payee name spelling.')
        ->and($audit?->after['status'] ?? null)->toBe(IntakeStatus::Released->value);
});

it('does not record a post-release correction on a non-released intake', function () {
    $user = userWithPermissions(['intakes.edit']);
    $intake = Intake::factory()->approved()->create();

    expect(fn () => intakeStatusService()->recordPostReleaseCorrection($intake, $user, 'Fix amount.'))
        ->toThrow(InvalidIntakeTransitionException::class);

    expect($intake->fresh()->status)->toBe(IntakeStatus::Approved)
        ->and(AuditLog::query()->count())->toBe(0);
});

it('maps invalid intake transitions to http 422', function () {
    $handler = app(ExceptionHandler::class);
    $request = Request::create('/intakes/1/release', 'POST', server: [
        'HTTP_ACCEPT' => 'application/json',
    ]);

    $response = $handler->render(
        $request,
        new InvalidIntakeTransitionException(IntakeStatus::Draft, 'released'),
    );

    expect($response->getStatusCode())->toBe(422);
});
