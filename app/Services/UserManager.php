<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class UserManager
{
    public function __construct(
        private AuditLogger $audit,
        private PermissionRegistrar $permissions,
    ) {}

    /**
     * @param  list<string>  $roleIds
     */
    public function create(string $name, string $email, string $password, array $roleIds): User
    {
        $user = DB::transaction(function () use ($name, $email, $password, $roleIds): User {
            $user = new User;
            $user->name = $name;
            $user->email = $email;
            $user->password = $password;
            $user->email_verified_at = now();
            $user->save();

            $this->syncRoles($user, $roleIds);

            return $user->refresh();
        });

        $this->permissions->forgetCachedPermissions();

        return $user;
    }

    public function update(User $user, string $name, string $email, ?string $password): User
    {
        $user->name = $name;
        $user->email = $email;

        if (is_string($password) && $password !== '') {
            $user->password = $password;
        }

        $user->save();

        return $user;
    }

    /**
     * @param  list<string>  $roleIds
     */
    public function syncRoles(User $user, array $roleIds): User
    {
        $user = DB::transaction(function () use ($user, $roleIds): User {
            $roles = Role::query()->whereIn('id', $roleIds)->orderBy('name')->get();
            $before = $this->roleNames($user->roles()->orderBy('name')->get());
            $after = $this->roleNames($roles);

            $this->guardLastSuperAdminRole($user, $after);

            if ($before !== $after) {
                $user->syncRoles($roles);

                $this->audit->log('user.roles_updated', $user, [
                    'roles' => $before,
                ], [
                    'roles' => $after,
                ]);
            }

            return $user->refresh();
        });

        $this->permissions->forgetCachedPermissions();

        return $user;
    }

    public function deactivate(User $user, User $actor): User
    {
        $user = DB::transaction(function () use ($user, $actor): User {
            $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($actor->is($user)) {
                throw ValidationException::withMessages([
                    'user' => 'You cannot deactivate your own account.',
                ]);
            }

            if ($user->deactivated_at !== null) {
                throw ValidationException::withMessages([
                    'user' => 'This account is already deactivated.',
                ]);
            }

            $this->guardLastActiveSuperAdmin($user, 'user', 'The last active Super Admin cannot be deactivated.');

            $deactivatedAt = now();

            $user->forceFill(['deactivated_at' => $deactivatedAt])->save();

            $this->invalidateSessions($user);

            $this->audit->log('user.deactivated', $user, [
                'deactivated_at' => null,
            ], [
                'deactivated_at' => $deactivatedAt->toIso8601String(),
            ], $actor);

            return $user;
        });

        $this->permissions->forgetCachedPermissions();

        return $user;
    }

    public function reactivate(User $user, User $actor): User
    {
        $user = DB::transaction(function () use ($user, $actor): User {
            $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($user->deactivated_at === null) {
                throw ValidationException::withMessages([
                    'user' => 'This account is already active.',
                ]);
            }

            $before = $user->deactivated_at->toIso8601String();
            $user->forceFill(['deactivated_at' => null])->save();

            $this->audit->log('user.reactivated', $user, [
                'deactivated_at' => $before,
            ], [
                'deactivated_at' => null,
            ], $actor);

            return $user;
        });

        $this->permissions->forgetCachedPermissions();

        return $user;
    }

    /**
     * @param  list<string>  $nextRoles
     */
    private function guardLastSuperAdminRole(User $user, array $nextRoles): void
    {
        $superAdmin = (string) config('permissions.super_admin_role');
        $hasRole = $user->roles()->where('name', $superAdmin)->exists();

        if (! $hasRole || in_array($superAdmin, $nextRoles, true) || $user->deactivated_at !== null) {
            return;
        }

        $this->guardLastActiveSuperAdmin($user, 'roles', 'The last active Super Admin cannot lose that role.');
    }

    private function guardLastActiveSuperAdmin(User $user, string $field, string $message): void
    {
        if ($user->deactivated_at !== null || ! $user->isSuperAdmin()) {
            return;
        }

        $activeSuperAdmins = User::query()
            ->whereNull('deactivated_at')
            ->whereHas('roles', fn ($query) => $query->where('name', config('permissions.super_admin_role')))
            ->lockForUpdate()
            ->count();

        if ($activeSuperAdmins <= 1) {
            throw ValidationException::withMessages([
                $field => $message,
            ]);
        }
    }

    /**
     * @param  iterable<mixed>  $roles
     * @return list<string>
     */
    private function roleNames(iterable $roles): array
    {
        $names = [];

        foreach ($roles as $role) {
            if ($role instanceof Role && $role->name !== '') {
                $names[] = $role->name;
            }
        }

        sort($names);

        return $names;
    }

    private function invalidateSessions(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table((string) config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->delete();
    }
}
