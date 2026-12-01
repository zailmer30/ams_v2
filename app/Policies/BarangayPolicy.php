<?php

namespace App\Policies;

use App\Models\Barangay;
use App\Models\User;

class BarangayPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('municipalities.view');
    }

    public function view(User $user, Barangay $barangay): bool
    {
        return $user->can('municipalities.view');
    }

    public function create(User $user): bool
    {
        return $user->can('municipalities.manage');
    }

    public function update(User $user, Barangay $barangay): bool
    {
        return $user->can('municipalities.manage');
    }

    public function delete(User $user, Barangay $barangay): bool
    {
        return $user->can('municipalities.manage');
    }
}
