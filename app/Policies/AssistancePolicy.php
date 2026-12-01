<?php

namespace App\Policies;

use App\Models\Assistance;
use App\Models\User;

class AssistancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('assistances.view');
    }

    public function view(User $user, Assistance $assistance): bool
    {
        return $user->can('assistances.view');
    }

    public function create(User $user): bool
    {
        return $user->can('assistances.manage');
    }

    public function update(User $user, Assistance $assistance): bool
    {
        return $user->can('assistances.manage');
    }

    public function delete(User $user, Assistance $assistance): bool
    {
        return $user->can('assistances.manage');
    }
}
