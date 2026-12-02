<?php

namespace App\Services\Intakes;

use App\Enums\IntakeStatus;
use App\Exceptions\InvalidIntakeTransitionException;
use App\Models\Intake;
use App\Models\IntakeStatusHistory;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Intake lifecycle transitions. HTTP verbs for these actions land in p3-intake-list.
 *
 * Allowed transitions:
 *   Draft      → For review  (intakes.submit)
 *   Returned   → For review  (intakes.submit)  — encoder edits the returned
 *                 intake and resubmits; this is an explicit product decision
 *                 so Returned is not a dead end.
 *   For review → Approved    (intakes.approve; sets approved_at and reviewed_by)
 *   Approved   → Released    (intakes.release)
 *   For review → Returned    (intakes.return; non-empty trimmed remark)
 *   Approved   → Returned    (intakes.return; non-empty trimmed remark)
 *   Draft      → (soft delete) (intakes.delete; IntakePolicy, even Super Admin)
 *
 * Released is final. Corrections after release call recordPostReleaseCorrection,
 * which does not change status and writes intake.corrected_after_release.
 *
 * Invalid transitions throw InvalidIntakeTransitionException (HTTP 422).
 * Missing permissions throw AuthorizationException (HTTP 403). Deleting a
 * non-Draft is 403 even when the actor has intakes.delete or is Super Admin.
 */
class IntakeStatusService
{
    public function __construct(
        private AuditLogger $audit,
        private ControlNumberGenerator $controlNumbers,
    ) {}

    public function submit(Intake $intake, User $actor): Intake
    {
        $this->denyUnlessCan($actor, 'intakes.submit');

        return $this->changeStatus(
            $intake,
            $actor,
            allowedFrom: [IntakeStatus::Draft, IntakeStatus::Returned],
            to: IntakeStatus::ForReview,
            action: 'submitted',
            auditAction: 'intake.submitted',
            afterLock: function (Intake $locked): void {
                if ($locked->control_number === null) {
                    $locked->control_number = $this->controlNumbers->assign($locked);
                }
            },
        );
    }

    public function approve(Intake $intake, User $actor): Intake
    {
        $this->denyUnlessCan($actor, 'intakes.approve');

        return $this->changeStatus(
            $intake,
            $actor,
            allowedFrom: [IntakeStatus::ForReview],
            to: IntakeStatus::Approved,
            action: 'approved',
            auditAction: 'intake.approved',
            afterLock: function (Intake $locked) use ($actor): void {
                $locked->approved_at = now();
                $locked->reviewed_by = $actor->id;
            },
        );
    }

    public function return(Intake $intake, User $actor, string $remark): Intake
    {
        $this->denyUnlessCan($actor, 'intakes.return');

        $remark = trim($remark);

        if ($remark === '') {
            throw ValidationException::withMessages([
                'remark' => 'A remark is required to return an intake.',
            ]);
        }

        return $this->changeStatus(
            $intake,
            $actor,
            allowedFrom: [IntakeStatus::ForReview, IntakeStatus::Approved],
            to: IntakeStatus::Returned,
            action: 'returned',
            auditAction: 'intake.returned',
            remark: $remark,
            afterLock: function (Intake $locked): void {
                $locked->approved_at = null;
                $locked->reviewed_by = null;
            },
        );
    }

    public function release(Intake $intake, User $actor): Intake
    {
        $this->denyUnlessCan($actor, 'intakes.release');

        return $this->changeStatus(
            $intake,
            $actor,
            allowedFrom: [IntakeStatus::Approved],
            to: IntakeStatus::Released,
            action: 'released',
            auditAction: 'intake.released',
        );
    }

    /**
     * Approve each id. One intake that is not For review rejects the batch,
     * and each id still goes through approve() so the permission is checked again.
     *
     * @param  list<string>  $ids
     */
    public function approveMany(User $actor, array $ids): int
    {
        $this->denyUnlessCan($actor, 'intakes.approve');

        return $this->runMany(
            $ids,
            'approved',
            function (Intake $intake): void {
                if ($intake->status !== IntakeStatus::ForReview) {
                    throw new InvalidIntakeTransitionException($intake->status, 'approved');
                }
            },
            function (Intake $intake) use ($actor): void {
                $this->approve($intake, $actor);
            },
        );
    }

    /**
     * Delete each draft. A non-draft rejects the whole batch with 403, even for Super Admin.
     *
     * @param  list<string>  $ids
     */
    public function deleteMany(User $actor, array $ids): int
    {
        return $this->runMany(
            $ids,
            'deleted',
            function (Intake $intake) use ($actor): void {
                if ($intake->status !== IntakeStatus::Draft || $actor->cannot('delete', $intake)) {
                    throw new AuthorizationException;
                }
            },
            function (Intake $intake) use ($actor): void {
                $this->delete($intake, $actor);
            },
        );
    }

    public function delete(Intake $intake, User $actor): void
    {
        if ($actor->cannot('delete', $intake)) {
            throw new AuthorizationException;
        }

        DB::transaction(function () use ($intake, $actor): void {
            $locked = $this->lock($intake);

            if ($locked->status !== IntakeStatus::Draft) {
                throw new AuthorizationException;
            }

            $this->recordHistory($locked, $actor, $locked->status, $locked->status, null);
            $this->audit->log('intake.deleted', $locked, [
                'status' => $locked->status->value,
            ], [
                'status' => $locked->status->value,
                'deleted' => true,
            ], $actor);

            $locked->delete();
        });
    }

    /**
     * Record a correction on a Released intake. Does not change status.
     * Requires intakes.edit (there is no dedicated correction permission).
     */
    public function recordPostReleaseCorrection(Intake $intake, User $actor, string $remark): Intake
    {
        $this->denyUnlessCan($actor, 'intakes.edit');

        $remark = trim($remark);

        if ($remark === '') {
            throw ValidationException::withMessages([
                'remark' => 'A remark is required to record a post-release correction.',
            ]);
        }

        return DB::transaction(function () use ($intake, $actor, $remark): Intake {
            $locked = $this->lock($intake);

            if ($locked->status !== IntakeStatus::Released) {
                throw new InvalidIntakeTransitionException($locked->status, 'corrected after release');
            }

            $this->audit->log('intake.corrected_after_release', $locked, [
                'status' => IntakeStatus::Released->value,
            ], [
                'status' => IntakeStatus::Released->value,
                'remark' => $remark,
            ], $actor);

            return $locked->refresh();
        });
    }

    /**
     * @param  list<IntakeStatus>  $allowedFrom
     * @param  (callable(Intake): void)|null  $afterLock
     */
    private function changeStatus(
        Intake $intake,
        User $actor,
        array $allowedFrom,
        IntakeStatus $to,
        string $action,
        string $auditAction,
        ?string $remark = null,
        ?callable $afterLock = null,
    ): Intake {
        return DB::transaction(function () use ($intake, $actor, $allowedFrom, $to, $action, $auditAction, $remark, $afterLock): Intake {
            $locked = $this->lock($intake);
            $from = $locked->status;

            if (! in_array($from, $allowedFrom, true)) {
                throw new InvalidIntakeTransitionException($from, $action);
            }

            if ($afterLock !== null) {
                $afterLock($locked);
            }

            $locked->status = $to;
            $locked->save();

            $this->recordHistory($locked, $actor, $from, $to, $remark);

            $after = ['status' => $to->value];

            if ($remark !== null) {
                $after['remark'] = $remark;
            }

            $this->audit->log($auditAction, $locked, [
                'status' => $from->value,
            ], $after, $actor);

            return $locked->refresh();
        }, 8);
    }

    private function lock(Intake $intake): Intake
    {
        return Intake::query()
            ->whereKey($intake->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function recordHistory(
        Intake $intake,
        User $actor,
        IntakeStatus $from,
        IntakeStatus $to,
        ?string $remark,
    ): IntakeStatusHistory {
        $history = new IntakeStatusHistory;
        $history->intake_id = $intake->id;
        $history->from_status = $from;
        $history->to_status = $to;
        $history->changed_by = $actor->id;
        $history->remark = $remark;
        $history->save();

        return $history;
    }

    /**
     * Check every row before the first write, then run the action. The callback
     * calls the single-intake method, which checks the permission and status again.
     *
     * @param  list<string>  $ids
     * @param  callable(Intake): void  $guard
     * @param  callable(Intake): void  $action
     */
    private function runMany(array $ids, string $verb, callable $guard, callable $action): int
    {
        $ids = array_values(array_unique($ids));

        if ($ids === []) {
            throw ValidationException::withMessages([
                'ids' => 'Select at least one intake.',
            ]);
        }

        return DB::transaction(function () use ($ids, $verb, $guard, $action): int {
            $intakes = Intake::query()->whereIn('id', $ids)->lockForUpdate()->get();

            if ($intakes->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'ids' => "One or more intakes could not be {$verb}.",
                ]);
            }

            foreach ($intakes as $intake) {
                $guard($intake);
            }

            foreach ($intakes as $intake) {
                $action($intake);
            }

            return $intakes->count();
        });
    }

    /**
     * @throws AuthorizationException
     */
    private function denyUnlessCan(User $actor, string $permission): void
    {
        if ($actor->cannot($permission)) {
            throw new AuthorizationException;
        }
    }
}
