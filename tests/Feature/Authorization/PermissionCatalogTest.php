<?php

use App\Authorization\PermissionCatalog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;

/**
 * The catalog is the spec. Keep this list identical to config/permissions.php.
 *
 * @return list<string>
 */
function expectedPermissions(): array
{
    return [
        'dashboard.view',
        'intakes.view',
        'intakes.create',
        'intakes.edit',
        'intakes.delete',
        'intakes.submit',
        'intakes.approve',
        'intakes.return',
        'intakes.release',
        'intakes.export',
        'assistances.view',
        'assistances.manage',
        'payees.view',
        'payees.manage',
        'fund_sources.view',
        'fund_sources.manage',
        'municipalities.view',
        'municipalities.manage',
        'users.view',
        'users.create',
        'users.edit',
        'users.delete',
        'roles.view',
        'roles.create',
        'roles.edit',
        'roles.delete',
        'settings.manage',
        'reports.view',
        'reports.print',
        'queue.view',
        'queue.serve',
        'queue.issue',
        'queue_services.manage',
        'counters.manage',
        'devices.manage',
        'queue_media.manage',
        'audit.view',
    ];
}

test('the permission catalog matches the spec including intakes export', function () {
    expect(PermissionCatalog::names())->toBe(expectedPermissions());
    expect(PermissionCatalog::names())->toContain('intakes.export');
    expect(config('permission.register_octane_reset_listener'))->toBeTrue();
});

test('the seeder persists every catalog permission and the starter roles', function () {
    $this->seed(RoleAndPermissionSeeder::class);

    $stored = Permission::query()->where('guard_name', 'web')->pluck('name')->all();

    expect($stored)->toEqualCanonicalizing(expectedPermissions());
    expect($stored)->toContain('intakes.export');
    expect(Permission::query()->count())->toBe(count(expectedPermissions()));

    $roles = Role::query()->with('permissions')->get()->keyBy('name');

    expect($roles->keys()->all())->toEqualCanonicalizing([
        'Super Admin',
        'Encoder',
        'Approver',
        'Releasing Officer',
        'Queue Staff',
        'Viewer',
    ]);

    expect($roles['Super Admin']->is_system)->toBeTrue();
    expect($roles['Super Admin']->permissions->pluck('name')->all())->toEqualCanonicalizing(expectedPermissions());
    expect($roles['Super Admin']->permissions->pluck('name'))->toContain('intakes.export');

    foreach (['Encoder', 'Approver', 'Releasing Officer', 'Queue Staff', 'Viewer'] as $name) {
        expect($roles[$name]->is_system)->toBeFalse();
        expect($roles[$name]->permissions->pluck('name'))->not->toContain('intakes.export');
    }

    $admin = User::query()->where('email', 'super-admin@example.com')->first();

    expect($admin)->not->toBeNull();
    expect($admin->hasRole('Super Admin'))->toBeTrue();
    expect($admin->deactivated_at)->toBeNull();
    expect(Hash::check('password', $admin->password))->toBeTrue();
});
