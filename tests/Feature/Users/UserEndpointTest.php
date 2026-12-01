<?php

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;

test('users with users view can list users', function () {
    $user = userWithPermissions(['users.view']);

    $this->actingAs($user)
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('users/index')->has('users.data'));
});

test('users without users view cannot list users', function () {
    $user = userWithPermissions(['dashboard.view']);

    $this->actingAs($user)->get(route('users.index'))->assertForbidden();
});

test('users with users create can open and submit the create form', function () {
    $user = userWithPermissions(['users.create', 'users.edit']);
    $role = Role::query()->where('key', 'like', 'grant-%')->firstOrFail();

    $this->actingAs($user)->get(route('users.create'))->assertOk();

    $this->actingAs($user)
        ->post(route('users.store'), [
            'name' => 'Juan dela Cruz',
            'email' => 'juan@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'roles' => [$role->id],
        ])
        ->assertRedirect();

    $created = User::query()->where('email', 'juan@example.com')->first();

    expect($created)->not->toBeNull();
    expect($created->deactivated_at)->toBeNull();
    expect($created->email_verified_at)->not->toBeNull();
    expect($created->hasRole($role))->toBeTrue();

    $log = AuditLog::query()->where('action', 'user.roles_updated')->first();
    expect($log->actor_id)->toBe($user->id);
    expect($log->before['roles'])->toBe([]);
    expect($log->after['roles'])->toBe([$role->name]);
});

test('users without users create cannot open or submit the create form', function () {
    $user = userWithPermissions(['users.view']);

    $this->actingAs($user)->get(route('users.create'))->assertForbidden();

    $this->actingAs($user)
        ->post(route('users.store'), [
            'name' => 'Juan dela Cruz',
            'email' => 'juan@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertForbidden();

    expect(User::query()->where('email', 'juan@example.com')->exists())->toBeFalse();
});

test('users with users edit can edit a user and assign roles', function () {
    $actor = userWithPermissions(['users.edit']);
    $subject = User::factory()->create();
    $role = Role::query()->where('key', 'like', 'grant-%')->firstOrFail();

    $this->actingAs($actor)
        ->get(route('users.edit', $subject))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('users/edit')->where('account.id', $subject->id));

    $this->actingAs($actor)
        ->put(route('users.update', $subject), [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ])
        ->assertRedirect(route('users.edit', $subject));

    expect($subject->fresh()->only(['name', 'email']))->toBe([
        'name' => 'Updated Name',
        'email' => 'updated@example.com',
    ]);

    $this->actingAs($actor)
        ->put(route('users.roles.update', $subject), [
            'roles' => [$role->id],
        ])
        ->assertRedirect(route('users.edit', $subject));

    expect($subject->fresh()->hasRole($role))->toBeTrue();

    $log = AuditLog::query()->where('action', 'user.roles_updated')->first();
    expect($log->subject_id)->toBe($subject->id);
    expect($log->before['roles'])->toBe([]);
    expect($log->after['roles'])->toBe([$role->name]);
    expect($log->actor_id)->toBe($actor->id);
});

test('users without users edit cannot edit a user or assign roles', function () {
    $actor = userWithPermissions(['users.view']);
    $subject = User::factory()->create(['name' => 'Original']);

    $this->actingAs($actor)->get(route('users.edit', $subject))->assertForbidden();

    $this->actingAs($actor)
        ->put(route('users.update', $subject), [
            'name' => 'Changed',
            'email' => 'changed@example.com',
        ])
        ->assertForbidden();

    $this->actingAs($actor)
        ->put(route('users.roles.update', $subject), [
            'roles' => [],
        ])
        ->assertForbidden();

    expect($subject->fresh()->name)->toBe('Original');
});

test('users delete deactivates an account and writes an audit entry', function () {
    $actor = userWithPermissions(['users.delete', 'users.edit']);
    $subject = User::factory()->create();

    $this->actingAs($actor)
        ->post(route('users.deactivate', $subject))
        ->assertRedirect(route('users.edit', $subject));

    $fresh = $subject->fresh();

    expect($fresh)->not->toBeNull();
    expect($fresh->deactivated_at)->not->toBeNull();
    expect(User::query()->count())->toBe(2);

    $log = AuditLog::query()->where('action', 'user.deactivated')->first();
    expect($log->actor_id)->toBe($actor->id);
    expect($log->subject_id)->toBe($subject->id);
    expect($log->before)->toBe(['deactivated_at' => null]);
    expect($log->after['deactivated_at'])->not->toBeNull();
});

test('users without users delete cannot deactivate an account', function () {
    $actor = userWithPermissions(['users.edit']);
    $subject = User::factory()->create();

    $this->actingAs($actor)
        ->post(route('users.deactivate', $subject))
        ->assertForbidden();

    expect($subject->fresh()->deactivated_at)->toBeNull();
    expect(AuditLog::query()->count())->toBe(0);
});

test('users with users edit can reactivate an account', function () {
    $actor = userWithPermissions(['users.edit']);
    $subject = User::factory()->create(['deactivated_at' => now()]);

    $this->actingAs($actor)
        ->post(route('users.reactivate', $subject))
        ->assertRedirect(route('users.edit', $subject));

    expect($subject->fresh()->deactivated_at)->toBeNull();

    $log = AuditLog::query()->where('action', 'user.reactivated')->first();
    expect($log->actor_id)->toBe($actor->id);
    expect($log->after)->toBe(['deactivated_at' => null]);
});

test('users without users edit cannot reactivate an account', function () {
    $actor = userWithPermissions(['users.view']);
    $subject = User::factory()->create(['deactivated_at' => now()]);

    $this->actingAs($actor)
        ->post(route('users.reactivate', $subject))
        ->assertForbidden();

    expect($subject->fresh()->deactivated_at)->not->toBeNull();
});

test('the last active super admin cannot lose the role or be deactivated', function () {
    $admin = superAdmin();
    $editor = userWithPermissions(['users.edit', 'users.delete']);

    $this->actingAs($editor)
        ->from(route('users.edit', $admin))
        ->put(route('users.roles.update', $admin), [
            'roles' => [],
        ])
        ->assertSessionHasErrors('roles');

    expect($admin->fresh()->isSuperAdmin())->toBeTrue();

    $this->actingAs($editor)
        ->from(route('users.edit', $admin))
        ->post(route('users.deactivate', $admin))
        ->assertSessionHasErrors('user');

    expect($admin->fresh()->deactivated_at)->toBeNull();
    expect(AuditLog::query()->count())->toBe(0);
});

test('a super admin can be changed when another active super admin remains', function () {
    $first = superAdmin();
    $second = User::factory()->create();
    $second->assignRole(Role::findByName('Super Admin', 'web'));
    $editor = userWithPermissions(['users.edit', 'users.delete']);

    $this->actingAs($editor)
        ->post(route('users.deactivate', $second))
        ->assertRedirect();

    expect($second->fresh()->deactivated_at)->not->toBeNull();
    expect($first->fresh()->isSuperAdmin())->toBeTrue();
    expect($first->fresh()->isLastActiveSuperAdmin())->toBeTrue();

    $third = User::factory()->create();
    $third->assignRole(Role::findByName('Super Admin', 'web'));
    $replacement = Role::query()->where('name', 'Viewer')->firstOrFail();

    $this->actingAs($editor)
        ->put(route('users.roles.update', $first), [
            'roles' => [$replacement->id],
        ])
        ->assertRedirect();

    expect($first->fresh()->isSuperAdmin())->toBeFalse();
    expect($first->fresh()->hasRole('Viewer'))->toBeTrue();
    expect($third->fresh()->isSuperAdmin())->toBeTrue();
});

test('a user cannot deactivate their own account', function () {
    $user = userWithPermissions(['users.delete']);

    $this->actingAs($user)
        ->from(route('users.edit', $user))
        ->post(route('users.deactivate', $user))
        ->assertSessionHasErrors('user');

    expect($user->fresh()->deactivated_at)->toBeNull();
});

test('a deactivated user cannot sign in and an existing session is ended', function () {
    $user = userWithPermissions(['dashboard.view']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();

    $user->forceFill(['deactivated_at' => now()])->save();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});
