<?php

use App\Authorization\PermissionCatalog;
use App\Models\Role;
use App\Models\User;
use Spatie\Permission\Models\Permission;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users with dashboard view can visit the dashboard', function () {
    PermissionCatalog::sync();

    $user = User::factory()->create();
    $role = new Role;
    $role->name = 'Dashboard viewer';
    $role->guard_name = 'web';
    $role->key = 'dashboard-viewer';
    $role->is_system = false;
    $role->save();
    $role->givePermissionTo(Permission::findByName('dashboard.view', 'web'));
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});

test('authenticated users without dashboard view are forbidden', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertForbidden();
});
