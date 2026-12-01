<?php

use App\Models\Assistance;
use App\Models\Intake;

test('assistances can be listed, created, and kept when an intake uses them', function () {
    $viewer = userWithPermissions(['assistances.view']);
    $manager = userWithPermissions(['assistances.view', 'assistances.manage']);
    $existing = Assistance::factory()->create(['name' => 'Medicine', 'slug' => 'medicine']);

    $this->actingAs($viewer)
        ->get(route('assistances.index', ['search' => 'Medicine']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('assistances/index')
            ->has('assistances.data', 1)
            ->where('assistances.data.0.id', $existing->id)
            ->has('descriptionOptions')
        );

    $this->actingAs($viewer)
        ->post(route('assistances.store'), [
            'name' => 'Blocked',
            'description' => 'hospital',
            'problem_presented' => 'Needs $bill.',
        ])
        ->assertForbidden();

    $this->actingAs($manager)
        ->post(route('assistances.store'), [
            'name' => 'Hospital Bill',
            'description' => 'hospital',
            'problem_presented' => 'The bill is $bill.',
        ])
        ->assertRedirect(route('assistances.index'));

    $created = Assistance::query()->where('name', 'Hospital Bill')->firstOrFail();

    expect($created->slug)->toBe('hospital-bill')
        ->and($created->description)->toBe('hospital');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'assistance.created',
        'subject_id' => $created->id,
        'actor_id' => $manager->id,
    ]);

    $this->actingAs($manager)
        ->from(route('assistances.index'))
        ->post(route('assistances.store'), [
            'name' => 'Unknown type',
            'description' => 'not-a-token',
            'problem_presented' => 'Text',
        ])
        ->assertSessionHasErrors('description');

    Intake::factory()->create(['assistance_id' => $created->id]);

    $this->actingAs($manager)
        ->post(route('assistances.deactivate', $created))
        ->assertRedirect(route('assistances.index'));

    expect($created->refresh()->is_active)->toBeFalse()
        ->and($created->trashed())->toBeFalse();

    $this->actingAs($manager)
        ->post(route('assistances.deactivate', $existing))
        ->assertRedirect(route('assistances.index'));

    expect(Assistance::withTrashed()->find($existing->id)?->trashed())->toBeTrue();
});
