<?php

namespace App\Policies;

use App\Models\FundSource;
use App\Models\User;

class FundSourcePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('fund_sources.view');
    }

    public function view(User $user, FundSource $fundSource): bool
    {
        return $user->can('fund_sources.view');
    }

    public function create(User $user): bool
    {
        return $user->can('fund_sources.manage');
    }

    public function update(User $user, FundSource $fundSource): bool
    {
        return $user->can('fund_sources.manage');
    }

    public function delete(User $user, FundSource $fundSource): bool
    {
        return $user->can('fund_sources.manage');
    }
}
