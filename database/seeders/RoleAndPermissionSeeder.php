<?php

namespace Database\Seeders;

use App\Authorization\PermissionCatalog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Seed the permission catalog, the locked Super Admin role, starter roles, and the bootstrap administrator.
     */
    public function run(): void
    {
        PermissionCatalog::sync();

        $superAdmin = $this->seedSuperAdminRole();
        $this->seedStarterRoles();
        $this->seedSuperAdminUser($superAdmin);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function seedSuperAdminRole(): Role
    {
        $role = Role::query()->firstOrCreate(
            ['name' => config('permissions.super_admin_role'), 'guard_name' => 'web'],
            [
                'key' => 'super-admin',
                'description' => 'Every permission, always. This system role cannot be renamed, repermissioned, or deleted.',
            ],
        );

        $role->key = 'super-admin';
        $role->is_system = true;
        $role->save();
        $role->syncPermissions(PermissionCatalog::names());

        return $role;
    }

    private function seedStarterRoles(): void
    {
        foreach ($this->starterRoles() as $name => $definition) {
            foreach ($definition['permissions'] as $permission) {
                if (! in_array($permission, PermissionCatalog::names(), true)) {
                    throw new RuntimeException("Unknown permission [{$permission}] on starter role [{$name}].");
                }
            }

            $role = Role::query()->where('name', $name)->where('guard_name', 'web')->first();

            if ($role !== null) {
                continue;
            }

            $role = new Role;
            $role->name = $name;
            $role->guard_name = 'web';
            $role->key = str($name)->slug()->toString();
            $role->description = $definition['description'];
            $role->is_system = false;
            $role->save();
            $role->syncPermissions($definition['permissions']);
        }
    }

    private function seedSuperAdminUser(Role $role): void
    {
        $email = config('permissions.super_admin.email');
        $password = config('permissions.super_admin.password');
        $name = config('permissions.super_admin.name');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            throw new RuntimeException('Set SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD before seeding.');
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $user = new User;
            $user->name = is_string($name) && $name !== '' ? $name : 'Super Admin';
            $user->email = $email;
            $user->password = $password;
            $user->email_verified_at = now();
            $user->save();
        }

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }
    }

    /**
     * Sensible starter grants. intakes.export stays off every starter role;
     * bulk intake export carries personal data and is Super Admin only until granted.
     *
     * @return array<string, array{description: string, permissions: list<string>}>
     */
    private function starterRoles(): array
    {
        $records = [
            'dashboard.view',
            'intakes.view',
            'assistances.view',
            'payees.view',
            'fund_sources.view',
            'municipalities.view',
        ];

        return [
            'Encoder' => [
                'description' => 'Encodes intakes from paper forms.',
                'permissions' => [
                    ...$records,
                    'intakes.create',
                    'intakes.edit',
                    'intakes.submit',
                ],
            ],
            'Approver' => [
                'description' => 'Reviews and approves intakes.',
                'permissions' => [
                    ...$records,
                    'intakes.approve',
                    'intakes.return',
                    'reports.view',
                ],
            ],
            'Releasing Officer' => [
                'description' => 'Releases cash, cheques, and guarantees.',
                'permissions' => [
                    ...$records,
                    'intakes.release',
                    'reports.view',
                    'reports.print',
                ],
            ],
            'Queue Staff' => [
                'description' => 'Serves a counter and issues queue tickets.',
                'permissions' => [
                    'dashboard.view',
                    'queue.view',
                    'queue.serve',
                    'queue.issue',
                ],
            ],
            'Viewer' => [
                'description' => 'Read-only access to records and reports.',
                'permissions' => [
                    ...$records,
                    'reports.view',
                ],
            ],
        ];
    }
}
