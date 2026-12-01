<?php

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;

test('audit index searches across action actor and subject', function () {
    $viewer = userWithPermissions(['audit.view']);
    $other = User::factory()->create(['name' => 'Other Actor', 'email' => 'other@example.com']);
    $subject = User::factory()->create();

    AuditLog::query()->create([
        'actor_id' => $other->id,
        'action' => 'user.deactivated',
        'subject_type' => User::class,
        'subject_id' => $subject->id,
        'before' => null,
        'after' => ['deactivated_at' => now()->toIso8601String()],
    ]);

    AuditLog::query()->create([
        'actor_id' => $viewer->id,
        'action' => 'role.created',
        'subject_type' => Role::class,
        'subject_id' => 1,
        'before' => null,
        'after' => ['name' => 'Clerk'],
    ]);

    $this->actingAs($viewer)
        ->get(route('audit.index', ['search' => 'Other Actor']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'user.deactivated')
            ->where('filters.search', 'Other Actor')
        );

    $this->actingAs($viewer)
        ->get(route('audit.index', ['search' => 'role.created']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'role.created')
        );
});

test('audit index filters by action actor and subject type', function () {
    $viewer = userWithPermissions(['audit.view']);
    $other = User::factory()->create(['name' => 'Other Actor']);
    $subject = User::factory()->create();

    AuditLog::query()->create([
        'actor_id' => $other->id,
        'action' => 'user.deactivated',
        'subject_type' => User::class,
        'subject_id' => $subject->id,
        'before' => null,
        'after' => null,
    ]);

    AuditLog::query()->create([
        'actor_id' => $viewer->id,
        'action' => 'role.created',
        'subject_type' => Role::class,
        'subject_id' => 9,
        'before' => null,
        'after' => ['name' => 'Clerk'],
    ]);

    $this->actingAs($viewer)
        ->get(route('audit.index', ['action' => 'role.created']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'role.created')
            ->where('filters.action', 'role.created')
        );

    $this->actingAs($viewer)
        ->get(route('audit.index', ['actor' => $other->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.actor.id', $other->id)
            ->where('filters.actor', (string) $other->id)
        );

    $this->actingAs($viewer)
        ->get(route('audit.index', ['subject_type' => 'User']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.subject_type', 'User')
            ->where('filters.subject_type', 'User')
        );
});

test('audit index unknown action or subject type returns an empty list', function () {
    $viewer = userWithPermissions(['audit.view']);

    AuditLog::query()->create([
        'actor_id' => $viewer->id,
        'action' => 'role.created',
        'subject_type' => Role::class,
        'subject_id' => 1,
        'before' => null,
        'after' => null,
    ]);

    $this->actingAs($viewer)
        ->get(route('audit.index', ['action' => 'not.a.real.action']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 0)
            ->where('filters.action', 'not.a.real.action')
        );

    $this->actingAs($viewer)
        ->get(route('audit.index', ['subject_type' => 'Intake']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 0)
            ->where('filters.subject_type', 'Intake')
        );
});

test('audit index to date includes through the end of the Manila day', function () {
    $viewer = userWithPermissions(['audit.view']);
    $subject = User::factory()->create();

    $included = AuditLog::query()->create([
        'actor_id' => $viewer->id,
        'action' => 'user.deactivated',
        'subject_type' => User::class,
        'subject_id' => $subject->id,
        'before' => null,
        'after' => null,
    ]);
    $included->forceFill([
        'created_at' => Carbon::parse('2026-12-01 23:59:59', 'Asia/Manila'),
    ])->save();

    $excluded = AuditLog::query()->create([
        'actor_id' => $viewer->id,
        'action' => 'user.reactivated',
        'subject_type' => User::class,
        'subject_id' => $subject->id,
        'before' => null,
        'after' => null,
    ]);
    $excluded->forceFill([
        'created_at' => Carbon::parse('2026-12-02 00:00:00', 'Asia/Manila'),
    ])->save();

    $this->actingAs($viewer)
        ->get(route('audit.index', ['from' => '2026-12-01', 'to' => '2026-12-01']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.id', $included->id)
            ->where('filters.from', '2026-12-01')
            ->where('filters.to', '2026-12-01')
        );
});

test('audit index per page falls back to 25 when the value is not allowed', function () {
    $viewer = userWithPermissions(['audit.view']);

    foreach (range(1, 26) as $i) {
        AuditLog::query()->create([
            'actor_id' => $viewer->id,
            'action' => 'role.created',
            'subject_type' => Role::class,
            'subject_id' => $i,
            'before' => null,
            'after' => ['i' => $i],
        ]);
    }

    $this->actingAs($viewer)
        ->get(route('audit.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 25)
            ->where('logs.per_page', 25)
            ->where('filters.search', '')
            ->where('filters.action', '')
            ->where('filters.actor', '')
            ->where('filters.subject_type', '')
            ->where('filters.from', '')
            ->where('filters.to', '')
            ->where('filters.per_page', 25)
            ->has('actions')
            ->has('actors.0.id')
            ->has('actors.0.name')
        );

    $this->actingAs($viewer)
        ->get(route('audit.index', ['per_page' => 10]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 10)
            ->where('logs.per_page', 10)
            ->where('filters.per_page', 10)
        );

    $this->actingAs($viewer)
        ->get(route('audit.index', ['per_page' => 12]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('logs.data', 25)
            ->where('logs.per_page', 25)
            ->where('filters.per_page', 25)
        );
});

test('audit index echoes applied filters and keeps them on pagination links', function () {
    $viewer = userWithPermissions(['audit.view']);

    foreach (range(1, 12) as $i) {
        AuditLog::query()->create([
            'actor_id' => $viewer->id,
            'action' => 'role.created',
            'subject_type' => Role::class,
            'subject_id' => $i,
            'before' => null,
            'after' => null,
        ]);
    }

    $this->actingAs($viewer)
        ->get(route('audit.index', [
            'action' => 'role.created',
            'per_page' => 10,
        ]))
        ->assertOk()
        ->assertInertia(function ($page) {
            $next = $page->toArray()['props']['logs']['next_page_url'];

            expect($next)->toBeString()
                ->toContain('action=role.created')
                ->toContain('per_page=10');

            return $page
                ->where('filters.action', 'role.created')
                ->where('filters.per_page', 10);
        });
});

test('audit index sorts by created at when requested', function () {
    $viewer = userWithPermissions(['audit.view']);

    $older = AuditLog::query()->create([
        'actor_id' => $viewer->id,
        'action' => 'role.created',
        'subject_type' => Role::class,
        'subject_id' => 1,
        'before' => null,
        'after' => null,
    ]);
    $older->forceFill([
        'created_at' => Carbon::parse('2026-11-01 08:00:00', 'Asia/Manila'),
    ])->save();

    $newer = AuditLog::query()->create([
        'actor_id' => $viewer->id,
        'action' => 'role.deleted',
        'subject_type' => Role::class,
        'subject_id' => 2,
        'before' => null,
        'after' => null,
    ]);
    $newer->forceFill([
        'created_at' => Carbon::parse('2026-12-01 08:00:00', 'Asia/Manila'),
    ])->save();

    $this->actingAs($viewer)
        ->get(route('audit.index', ['sort' => 'created_at', 'direction' => 'asc']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('logs.data.0.id', $older->id)
            ->where('logs.data.1.id', $newer->id)
            ->where('filters.sort', 'created_at')
            ->where('filters.direction', 'asc')
        );

    $this->actingAs($viewer)
        ->get(route('audit.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('logs.data.0.id', $newer->id)
            ->where('filters.sort', '')
            ->where('filters.direction', '')
        );
});

test('audit index unknown sort falls back to newest first', function () {
    $viewer = userWithPermissions(['audit.view']);

    $older = AuditLog::query()->create([
        'actor_id' => $viewer->id,
        'action' => 'role.created',
        'subject_type' => Role::class,
        'subject_id' => 1,
        'before' => null,
        'after' => null,
    ]);
    $older->forceFill([
        'created_at' => Carbon::parse('2026-11-01 08:00:00', 'Asia/Manila'),
    ])->save();

    $newer = AuditLog::query()->create([
        'actor_id' => $viewer->id,
        'action' => 'role.deleted',
        'subject_type' => Role::class,
        'subject_id' => 2,
        'before' => null,
        'after' => null,
    ]);
    $newer->forceFill([
        'created_at' => Carbon::parse('2026-12-01 08:00:00', 'Asia/Manila'),
    ])->save();

    $this->actingAs($viewer)
        ->get(route('audit.index', ['sort' => 'action', 'direction' => 'asc']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('logs.data.0.id', $newer->id)
            ->where('filters.sort', '')
            ->where('filters.direction', '')
        );
});

test('users without audit view cannot read the audit log', function () {
    $user = userWithPermissions(['roles.view']);

    $this->actingAs($user)
        ->get(route('audit.index', ['search' => 'x']))
        ->assertForbidden();
});
