<?php

namespace App\Policies;

use App\Enums\IntakeStatus;
use App\Models\Intake;
use App\Models\User;

class IntakePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('intakes.view');
    }

    public function view(User $user, Intake $intake): bool
    {
        return $user->can('intakes.view');
    }

    public function create(User $user): bool
    {
        return $user->can('intakes.create');
    }

    /**
     * Encoders may edit Draft and Returned intakes only. Returned intakes
     * are edited then resubmitted (see IntakeStatusService::submit).
     */
    public function update(User $user, Intake $intake): bool
    {
        if (! in_array($intake->status, [IntakeStatus::Draft, IntakeStatus::Returned], true)) {
            return false;
        }

        return $user->can('intakes.edit');
    }

    /**
     * Only Draft intakes may be deleted, even by Super Admin. Gate::before
     * skips its Super Admin bypass for this ability (see AppServiceProvider).
     */
    public function delete(User $user, Intake $intake): bool
    {
        if ($intake->status !== IntakeStatus::Draft) {
            return false;
        }

        return $user->can('intakes.delete');
    }
}
