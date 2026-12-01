<?php

use App\Models\Role;
use App\Models\User;

test('users index searches by name or email', function () {
    $actor = userWithPermissions(['users.view']);
    $named = User::factory()->create([
        'name' => 'Juan dela Cruz',
        'email' => 'juan@example.com',
    ]);
    User::factory()->create([
        'name' => 'Maria Santos',
        'email' => 'maria@example.com',
    ]);

    $this->actingAs($actor)
        ->get(route('users.index', ['search' => 'Juan']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('users/index')
            ->has('users.data', 1)
            ->where('users.data.0.id', $named->id)
            ->where('filters.search', 'Juan')
            ->where('filters.per_page', 15)
        );

    $this->actingAs($actor)
        ->get(route('users.index', ['search' => 'maria@']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.email', 'maria@example.com')
            ->where('filters.search', 'maria@')
        );
});

test('users index filters by role key', function () {
    $actor = userWithPermissions(['users.view']);
    $clerkRole = new Role;
    $clerkRole->name = 'Clerk';
    $clerkRole->guard_name = 'web';
    $clerkRole->key = 'clerk';
    $clerkRole->save();

    $clerk = User::factory()->create(['name' => 'Ana Clerk']);
    $clerk->assignRole($clerkRole);
    User::factory()->create(['name' => 'Bob None']);

    $this->actingAs($actor)
        ->get(route('users.index', ['role' => 'clerk']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $clerk->id)
            ->where('filters.role', 'clerk')
            ->has('roles')
        );
});

test('users index filters by active and deactivated status', function () {
    $actor = userWithPermissions(['users.view']);
    $active = User::factory()->create(['name' => 'Active User']);
    $deactivated = User::factory()->deactivated()->create(['name' => 'Zed Deactivated']);

    $this->actingAs($actor)
        ->get(route('users.index', ['status' => 'deactivated']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.id', $deactivated->id)
            ->where('filters.status', 'deactivated')
        );

    $this->actingAs($actor)
        ->get(route('users.index', ['status' => 'active']))
        ->assertOk()
        ->assertInertia(function ($page) use ($active, $deactivated) {
            $ids = collect($page->toArray()['props']['users']['data'])->pluck('id')->all();

            expect($ids)->toContain($active->id)->not->toContain($deactivated->id);

            return $page->where('filters.status', 'active');
        });
});

test('users index unknown role or status returns an empty list', function () {
    $actor = userWithPermissions(['users.view']);
    User::factory()->create();

    $this->actingAs($actor)
        ->get(route('users.index', ['role' => 'does-not-exist']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('users.data', 0)
            ->where('filters.role', 'does-not-exist')
        );

    $this->actingAs($actor)
        ->get(route('users.index', ['status' => 'archived']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('users.data', 0)
            ->where('filters.status', 'archived')
        );
});

test('users index per page falls back to 15 when the value is not allowed', function () {
    $actor = userWithPermissions(['users.view']);
    User::factory()->count(20)->create();

    $this->actingAs($actor)
        ->get(route('users.index', ['per_page' => 10]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('users.data', 10)
            ->where('users.per_page', 10)
            ->where('filters.per_page', 10)
        );

    $this->actingAs($actor)
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('users.data', 15)
            ->where('users.per_page', 15)
            ->where('filters.search', '')
            ->where('filters.role', '')
            ->where('filters.status', '')
            ->where('filters.per_page', 15)
        );

    $this->actingAs($actor)
        ->get(route('users.index', ['per_page' => 7]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('users.data', 15)
            ->where('users.per_page', 15)
            ->where('filters.per_page', 15)
        );
});

test('users index pagination links keep the applied filters', function () {
    $actor = userWithPermissions(['users.view']);
    User::factory()->count(20)->create();

    $this->actingAs($actor)
        ->get(route('users.index', ['status' => 'active', 'per_page' => 10]))
        ->assertOk()
        ->assertInertia(function ($page) {
            $next = $page->toArray()['props']['users']['next_page_url'];

            expect($next)->toBeString()
                ->toContain('status=active')
                ->toContain('per_page=10');

            return $page;
        });
});

test('users without users view cannot list users', function () {
    $user = userWithPermissions(['dashboard.view']);

    $this->actingAs($user)->get(route('users.index', ['search' => 'x']))->assertForbidden();
});
