<?php

use App\Authorization\PermissionCatalog;
use App\Models\AuditLog;
use App\Models\Role;
use Database\Seeders\RoleAndPermissionSeeder;

test('users with roles view can open the roles page', function () {
    $user = userWithPermissions(['roles.view']);

    $this->actingAs($user)
        ->get(route('roles.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('roles/index')
            ->has('modules')
            ->has('actions')
            ->where('actions', fn ($actions) => collect($actions)->contains('export'))
        );
});

test('users without roles view cannot open the roles page', function () {
    $user = userWithPermissions(['dashboard.view']);

    $this->actingAs($user)
        ->get(route('roles.index'))
        ->assertForbidden();
});

test('users with roles create can create a role and it is audited', function () {
    $user = userWithPermissions(['roles.create', 'roles.view']);

    $this->actingAs($user)
        ->post(route('roles.store'), [
            'name' => 'Social Worker',
            'description' => 'Interviews clients and encodes intakes.',
            'permissions' => ['intakes.view', 'intakes.create', 'intakes.export'],
        ])
        ->assertRedirect();

    $role = Role::query()->where('name', 'Social Worker')->first();

    expect($role)->not->toBeNull();
    expect($role->is_system)->toBeFalse();
    expect($role->permissions->pluck('name')->all())->toEqualCanonicalizing([
        'intakes.view',
        'intakes.create',
        'intakes.export',
    ]);

    $log = AuditLog::query()->where('action', 'role.created')->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($user->id);
    expect($log->before)->toBeNull();
    expect($log->after['name'])->toBe('Social Worker');
    expect($log->after['permissions'])->toEqualCanonicalizing([
        'intakes.create',
        'intakes.export',
        'intakes.view',
    ]);
    expect($log->created_at)->not->toBeNull();
});

test('users without roles create cannot create a role', function () {
    $user = userWithPermissions(['roles.view']);

    $this->actingAs($user)
        ->post(route('roles.store'), [
            'name' => 'Social Worker',
            'description' => null,
            'permissions' => [],
        ])
        ->assertForbidden();

    expect(Role::query()->where('name', 'Social Worker')->exists())->toBeFalse();
    expect(AuditLog::query()->count())->toBe(0);
});

test('users with roles edit can rename a role and change its permissions', function () {
    $user = userWithPermissions(['roles.edit', 'roles.view']);
    $role = new Role;
    $role->name = 'Encoder';
    $role->guard_name = 'web';
    $role->key = 'encoder';
    $role->description = 'Old description';
    $role->is_system = false;
    $role->save();
    $role->syncPermissions(['intakes.view']);

    $this->actingAs($user)
        ->from(route('roles.index', ['role' => $role->id]))
        ->put(route('roles.update', $role), [
            'name' => 'Intake Encoder',
            'description' => 'Encodes intakes.',
            'permissions' => ['intakes.view', 'intakes.submit'],
        ])
        ->assertRedirect(route('roles.index', ['role' => $role->id]));

    $role->refresh();

    expect($role->name)->toBe('Intake Encoder');
    expect($role->key)->toBe('encoder');
    expect($role->permissions->pluck('name')->all())->toEqualCanonicalizing([
        'intakes.view',
        'intakes.submit',
    ]);

    $renamed = AuditLog::query()->where('action', 'role.renamed')->first();
    expect($renamed->actor_id)->toBe($user->id);
    expect($renamed->before)->toBe(['name' => 'Encoder']);
    expect($renamed->after)->toBe(['name' => 'Intake Encoder']);

    $permissions = AuditLog::query()->where('action', 'role.permissions_updated')->first();
    expect($permissions->before['permissions'])->toBe(['intakes.view']);
    expect($permissions->after['permissions'])->toBe(['intakes.submit', 'intakes.view']);
});

test('users without roles edit cannot update a role', function () {
    $user = userWithPermissions(['roles.view']);
    $role = new Role;
    $role->name = 'Encoder';
    $role->guard_name = 'web';
    $role->key = 'encoder';
    $role->is_system = false;
    $role->save();

    $this->actingAs($user)
        ->put(route('roles.update', $role), [
            'name' => 'Changed',
            'description' => null,
            'permissions' => [],
        ])
        ->assertForbidden();

    expect($role->fresh()->name)->toBe('Encoder');
});

test('users with roles delete can delete a role and it is audited', function () {
    $user = userWithPermissions(['roles.delete']);
    $role = new Role;
    $role->name = 'Temporary';
    $role->guard_name = 'web';
    $role->key = 'temporary';
    $role->is_system = false;
    $role->save();
    $role->syncPermissions(['dashboard.view']);

    $this->actingAs($user)
        ->delete(route('roles.destroy', $role))
        ->assertRedirect(route('roles.index'));

    expect(Role::query()->find($role->id))->toBeNull();

    $log = AuditLog::query()->where('action', 'role.deleted')->first();
    expect($log->actor_id)->toBe($user->id);
    expect($log->before['name'])->toBe('Temporary');
    expect($log->before['permissions'])->toBe(['dashboard.view']);
    expect($log->after)->toBeNull();
});

test('users without roles delete cannot delete a role', function () {
    $user = userWithPermissions(['roles.view']);
    $role = new Role;
    $role->name = 'Temporary';
    $role->guard_name = 'web';
    $role->key = 'temporary';
    $role->is_system = false;
    $role->save();

    $this->actingAs($user)
        ->delete(route('roles.destroy', $role))
        ->assertForbidden();

    expect(Role::query()->find($role->id))->not->toBeNull();
});

test('the super admin role cannot be renamed repermissioned or deleted', function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $admin = superAdmin();
    $role = Role::query()->where('is_system', true)->firstOrFail();

    $this->actingAs($admin)
        ->from(route('roles.index'))
        ->put(route('roles.update', $role), [
            'name' => 'Owner',
            'description' => 'Unlocked',
            'permissions' => ['dashboard.view'],
        ])
        ->assertSessionHasErrors('role');

    $role->refresh();

    expect($role->name)->toBe('Super Admin');
    expect($role->permissions)->toHaveCount(count(PermissionCatalog::names()));
    expect(AuditLog::query()->count())->toBe(0);

    $this->actingAs($admin)
        ->from(route('roles.index'))
        ->delete(route('roles.destroy', $role))
        ->assertSessionHasErrors('role');

    expect(Role::query()->find($role->id))->not->toBeNull();
    expect(AuditLog::query()->count())->toBe(0);
});

test('a reserved super admin name cannot be used for a new role', function () {
    $user = userWithPermissions(['roles.create']);

    $this->actingAs($user)
        ->from(route('roles.index'))
        ->post(route('roles.store'), [
            'name' => 'super admin',
            'description' => null,
            'permissions' => [],
        ])
        ->assertSessionHasErrors('name');
});
