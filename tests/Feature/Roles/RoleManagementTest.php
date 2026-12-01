<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

/*
 * Phase 0 — dynamic roles via spatie/laravel-permission.
 * Check roles.view / roles.create / roles.edit / roles.delete and
 * users.edit / users.delete, never role names.
 * Audit rows use actor_id. Permission edits log role.permissions_updated.
 * User role assignment is PUT /users/{user}/roles and logs user.roles_updated.
 * Super Admin protections are validation errors, not 403.
 * Do not use the retired names roles.manage or users.manage.
 */

it('lists roles for a user with roles.view', function () {
    $user = userWithPermissions(['roles.view']);

    $this->actingAs($user)
        ->get('/roles')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('roles/index'));
});

it('creates a role with a set of permissions and writes an audit log', function () {
    $user = userWithPermissions(['roles.create']);

    $this->actingAs($user)
        ->post('/roles', [
            'name' => 'Reviewer',
            'permissions' => ['intakes.view', 'intakes.approve'],
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('roles', ['name' => 'Reviewer']);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'role.created',
        'actor_id' => $user->id,
    ]);
});

it('updates a role permission set and writes an audit log', function () {
    $user = userWithPermissions(['roles.edit']);

    $role = Role::query()->create([
        'name' => 'Reviewer',
        'guard_name' => 'web',
        'key' => 'reviewer',
    ]);
    $role->givePermissionTo('intakes.view');

    $this->actingAs($user)
        ->put('/roles/'.$role->id, [
            'name' => 'Reviewer',
            'permissions' => ['intakes.view', 'intakes.return'],
        ])
        ->assertRedirect();

    expect($role->fresh()->hasPermissionTo('intakes.return'))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'role.permissions_updated',
        'actor_id' => $user->id,
    ]);
});

it('deletes a non-protected role and writes an audit log', function () {
    $user = userWithPermissions(['roles.delete']);

    $role = Role::query()->create([
        'name' => 'Temporary',
        'guard_name' => 'web',
        'key' => 'temporary',
    ]);

    $this->actingAs($user)
        ->delete('/roles/'.$role->id)
        ->assertRedirect('/roles');

    $this->assertDatabaseMissing('roles', ['id' => $role->id]);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'role.deleted',
        'actor_id' => $user->id,
    ]);
});

it('does not allow the seeded Super Admin role to be deleted', function () {
    $user = userWithPermissions(['roles.delete']);
    $this->seed(RoleAndPermissionSeeder::class);

    $superAdmin = Role::findByName('Super Admin');

    $this->actingAs($user)
        ->from('/roles')
        ->delete('/roles/'.$superAdmin->id)
        ->assertRedirect('/roles')
        ->assertSessionHasErrors('role');

    $this->assertDatabaseHas('roles', ['id' => $superAdmin->id, 'name' => 'Super Admin']);
});

it('does not allow the Super Admin role to be stripped of its permissions', function () {
    $user = userWithPermissions(['roles.edit']);
    $this->seed(RoleAndPermissionSeeder::class);

    $superAdmin = Role::findByName('Super Admin');
    $before = $superAdmin->permissions()->pluck('name')->sort()->values();

    $this->actingAs($user)
        ->from('/roles')
        ->put('/roles/'.$superAdmin->id, [
            'name' => 'Super Admin',
            'permissions' => [],
        ])
        ->assertRedirect('/roles')
        ->assertSessionHasErrors('role');

    $after = $superAdmin->fresh()->permissions()->pluck('name')->sort()->values();

    expect($after)->toEqual($before);
});

it('does not allow the last Super Admin user to be deactivated or demoted', function () {
    $actor = userWithPermissions(['users.delete', 'users.edit']);
    $this->seed(RoleAndPermissionSeeder::class);

    $lastSuperAdmin = User::query()->where('email', config('permissions.super_admin.email'))->firstOrFail();

    $this->actingAs($actor)
        ->from('/users/'.$lastSuperAdmin->id.'/edit')
        ->post('/users/'.$lastSuperAdmin->id.'/deactivate')
        ->assertRedirect('/users/'.$lastSuperAdmin->id.'/edit')
        ->assertSessionHasErrors('user');

    expect($lastSuperAdmin->fresh()->deactivated_at)->toBeNull();

    $this->actingAs($actor)
        ->from('/users/'.$lastSuperAdmin->id.'/edit')
        ->put('/users/'.$lastSuperAdmin->id.'/roles', [
            'roles' => [],
        ])
        ->assertRedirect('/users/'.$lastSuperAdmin->id.'/edit')
        ->assertSessionHasErrors('roles');

    expect($lastSuperAdmin->fresh()->hasRole('Super Admin'))->toBeTrue();
});

it('allows a second Super Admin to be demoted while one remains, and audit-logs the change', function () {
    $actor = userWithPermissions(['users.edit']);
    $this->seed(RoleAndPermissionSeeder::class);

    $first = User::query()->where('email', config('permissions.super_admin.email'))->firstOrFail();
    $second = User::factory()->create();
    $second->assignRole('Super Admin');

    $this->actingAs($actor)
        ->put('/users/'.$second->id.'/roles', [
            'roles' => [],
        ])
        ->assertRedirect();

    expect($second->fresh()->hasRole('Super Admin'))->toBeFalse();
    expect($first->fresh()->hasRole('Super Admin'))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'user.roles_updated',
        'actor_id' => $actor->id,
    ]);
});

it('applies a permission revocation on the next request without a redeploy', function () {
    $user = User::factory()->create();
    $role = Role::query()->create([
        'name' => 'Clerk',
        'guard_name' => 'web',
        'key' => 'clerk',
    ]);
    $role->givePermissionTo('intakes.view');
    $user->assignRole($role);

    $this->actingAs($user)->get('/intakes')->assertOk();

    $role->revokePermissionTo('intakes.view');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->actingAs($user)->get('/intakes')->assertForbidden();
})->todo('Phase 0: enable when /intakes exists. On staging with several Octane workers, also tag @octane and assert a second worker sees the revocation (shared cache + register_octane_reset_listener).');
