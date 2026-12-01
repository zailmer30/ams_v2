<?php

use App\Authorization\PermissionCatalog;
use App\Models\Role;
use Inertia\Testing\AssertableInertia as Assert;

test('guests receive empty auth permissions and roles', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', [])
            ->where('auth.roles', [])
        );
});

test('auth permissions are the flat grants of the signed in user', function () {
    $user = userWithPermissions(['intakes.view', 'dashboard.view']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', ['dashboard.view', 'intakes.view'])
            ->where('auth.roles', $user->roleNames())
        );
});

test('a forbidden page still shares auth permissions', function () {
    $user = userWithPermissions(['dashboard.view']);

    $this->actingAs($user)
        ->get(route('roles.index'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/403')
            ->where('permission', 'roles.view')
            ->where('auth.permissions', ['dashboard.view'])
        );
});

test('super admin receives the full catalog even with an empty permission set', function () {
    $admin = superAdmin();
    $role = Role::findByName('Super Admin', 'web');
    $role->syncPermissions([]);

    $this->actingAs($admin)
        ->get(route('roles.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.permissions', PermissionCatalog::names())
            ->where('auth.roles', ['Super Admin'])
        );

    expect($admin->fresh()->permissionNames())->toBe(PermissionCatalog::names());
});
