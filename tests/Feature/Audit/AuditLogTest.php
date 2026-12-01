<?php

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;

test('users with audit view can read the audit log', function () {
    $user = userWithPermissions(['audit.view', 'roles.create']);

    $this->actingAs($user)->post(route('roles.store'), [
        'name' => 'Field Officer',
        'description' => 'Visits municipalities.',
        'permissions' => ['municipalities.view'],
    ])->assertRedirect();

    $this->actingAs($user)
        ->get(route('audit.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('audit/index')
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'role.created')
            ->where('logs.data.0.actor.id', $user->id)
            ->where('logs.data.0.actor.name', $user->name)
            ->where('logs.data.0.after.name', 'Field Officer')
            ->where('logs.data.0.before', null)
        );
});

test('users without audit view cannot read the audit log', function () {
    $user = userWithPermissions(['roles.view']);

    $this->actingAs($user)
        ->get(route('audit.index'))
        ->assertForbidden();
});

test('role and user changes record who when and the before and after values', function () {
    $user = userWithPermissions(['roles.create', 'roles.edit', 'roles.delete', 'users.edit', 'users.delete']);
    $subject = User::factory()->create();

    $this->actingAs($user)->post(route('roles.store'), [
        'name' => 'Clerk',
        'description' => 'Files records.',
        'permissions' => ['intakes.view'],
    ]);

    $role = Role::query()->where('name', 'Clerk')->firstOrFail();

    $this->actingAs($user)->put(route('roles.update', $role), [
        'name' => 'Records Clerk',
        'description' => 'Files records.',
        'permissions' => ['intakes.view', 'reports.view'],
    ]);

    $this->actingAs($user)->put(route('users.roles.update', $subject), [
        'roles' => [$role->id],
    ]);

    $this->actingAs($user)->post(route('users.deactivate', $subject));
    $this->actingAs($user)->delete(route('roles.destroy', $role));

    expect(AuditLog::query()->orderBy('id')->pluck('action')->all())->toBe([
        'role.created',
        'role.permissions_updated',
        'role.renamed',
        'user.roles_updated',
        'user.deactivated',
        'role.deleted',
    ]);

    $entries = AuditLog::query()->orderBy('id')->get();

    expect($entries->every(fn (AuditLog $entry) => $entry->actor_id === $user->id && $entry->created_at !== null))->toBeTrue();
    expect($entries[2]->before['name'])->toBe('Clerk');
    expect($entries[2]->after['name'])->toBe('Records Clerk');
    expect($entries[3]->before['roles'])->toBe([]);
    expect($entries[3]->after['roles'])->toBe(['Records Clerk']);
    expect($entries[4]->before['deactivated_at'])->toBeNull();
    expect($entries[4]->after['deactivated_at'])->not->toBeNull();
});
