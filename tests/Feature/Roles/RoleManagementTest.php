<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

/*
 * Phase 0 — dynamic roles via spatie/laravel-permission.
 * Marked todo until role routes, the seeded Super Admin role, and the audit
 * log exist. Keep the assertions; remove ->todo() when Backend lands the
 * endpoints. Check roles.view / roles.create / roles.edit / roles.delete and
 * users.view / users.create / users.edit / users.delete, never role names.
 * Do not use the retired names roles.manage or users.manage.
 */

it('lists roles for a user with roles.view', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('roles.view');

    $this->actingAs($user)
        ->get('/roles')
        ->assertOk();
})->todo('Phase 0: role index route and Inertia page are not in the starter kit yet.');

it('creates a role with a set of permissions and writes an audit log', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('roles.create');

    $this->actingAs($user)
        ->post('/roles', [
            'name' => 'Reviewer',
            'permissions' => ['intakes.view', 'intakes.approve'],
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('roles', ['name' => 'Reviewer']);

    // Replace the table/column names with the real audit schema when it exists.
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'role.created',
        'user_id' => $user->id,
    ]);
})->todo('Phase 0: role store endpoint and audit log table are not built yet.');

it('updates a role permission set and writes an audit log', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('roles.edit');

    $role = Role::create(['name' => 'Reviewer']);
    $role->givePermissionTo('intakes.view');

    $this->actingAs($user)
        ->put('/roles/'.$role->id, [
            'name' => 'Reviewer',
            'permissions' => ['intakes.view', 'intakes.return'],
        ])
        ->assertRedirect();

    expect($role->fresh()->hasPermissionTo('intakes.return'))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'role.updated',
        'user_id' => $user->id,
    ]);
})->todo('Phase 0: role update endpoint and audit log table are not built yet.');

it('deletes a non-protected role and writes an audit log', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('roles.delete');

    $role = Role::create(['name' => 'Temporary']);

    $this->actingAs($user)
        ->delete('/roles/'.$role->id)
        ->assertRedirect();

    $this->assertDatabaseMissing('roles', ['id' => $role->id]);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'role.deleted',
        'user_id' => $user->id,
    ]);
})->todo('Phase 0: role destroy endpoint and audit log table are not built yet.');

it('does not allow the seeded Super Admin role to be deleted', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('roles.delete');

    $superAdmin = Role::findByName('Super Admin');

    $this->actingAs($user)
        ->delete('/roles/'.$superAdmin->id)
        ->assertForbidden();

    $this->assertDatabaseHas('roles', ['id' => $superAdmin->id, 'name' => 'Super Admin']);
})->todo('Phase 0: seed Super Admin and protect it from deletion.');

it('does not allow the Super Admin role to be stripped of its permissions', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('roles.edit');

    $superAdmin = Role::findByName('Super Admin');
    $before = $superAdmin->permissions()->pluck('name')->sort()->values();

    $this->actingAs($user)
        ->put('/roles/'.$superAdmin->id, [
            'name' => 'Super Admin',
            'permissions' => [],
        ])
        ->assertForbidden();

    $after = $superAdmin->fresh()->permissions()->pluck('name')->sort()->values();

    expect($after)->toEqual($before);
})->todo('Phase 0: reject permission sync that would strip Super Admin.');

it('does not allow the last Super Admin user to be deactivated or demoted', function () {
    $actor = User::factory()->create();
    $actor->givePermissionTo(['users.delete', 'users.edit']);

    $lastSuperAdmin = User::factory()->create();
    $lastSuperAdmin->assignRole('Super Admin');

    $this->actingAs($actor)
        ->post('/users/'.$lastSuperAdmin->id.'/deactivate')
        ->assertForbidden();

    expect($lastSuperAdmin->fresh()->deactivated_at)->toBeNull();

    $this->actingAs($actor)
        ->put('/users/'.$lastSuperAdmin->id, [
            'roles' => [],
        ])
        ->assertForbidden();

    expect($lastSuperAdmin->fresh()->hasRole('Super Admin'))->toBeTrue();
})->todo('Phase 0: last Super Admin cannot be deactivated or demoted. Users are deactivated, never deleted. Confirm the deactivated_at column name.');

it('allows a second Super Admin to be demoted while one remains, and audit-logs the change', function () {
    $actor = User::factory()->create();
    $actor->givePermissionTo('users.edit');

    $first = User::factory()->create();
    $first->assignRole('Super Admin');
    $second = User::factory()->create();
    $second->assignRole('Super Admin');

    $this->actingAs($actor)
        ->put('/users/'.$second->id, [
            'roles' => [],
        ])
        ->assertRedirect();

    expect($second->fresh()->hasRole('Super Admin'))->toBeFalse();
    expect($first->fresh()->hasRole('Super Admin'))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'user.roles.updated',
        'user_id' => $actor->id,
    ]);
})->todo('Phase 0: user-role assignment and audit log are not built yet.');

it('applies a permission revocation on the next request without a redeploy', function () {
    $user = User::factory()->create();
    $role = Role::create(['name' => 'Clerk']);
    $role->givePermissionTo('intakes.view');
    $user->assignRole($role);

    $this->actingAs($user)->get('/intakes')->assertOk();

    $role->revokePermissionTo('intakes.view');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->actingAs($user)->get('/intakes')->assertForbidden();
})->todo('Phase 0: enable when /intakes exists. On staging with several Octane workers, also tag @octane and assert a second worker sees the revocation (shared cache + register_octane_reset_listener).');
