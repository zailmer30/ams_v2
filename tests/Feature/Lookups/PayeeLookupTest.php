<?php

use App\Models\Intake;
use App\Models\Payee;

test('payees can be listed and a duplicate name is rejected', function () {
    $viewer = userWithPermissions(['payees.view']);
    $manager = userWithPermissions(['payees.view', 'payees.manage']);
    Payee::factory()->create(['name' => 'Southern Philippines Medical Center']);

    $this->actingAs($viewer)
        ->get(route('payees.index', ['search' => 'Southern']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('payees/index')
            ->has('payees.data', 1)
            ->has('payeeTypes')
        );

    $this->actingAs($viewer)
        ->post(route('payees.store'), [
            'name' => 'New Payee',
            'payee_type' => 'hospital',
        ])
        ->assertForbidden();

    $this->actingAs($manager)
        ->post(route('payees.store'), [
            'name' => 'Davao Regional Hospital',
            'payee_type' => 'hospital',
            'signatory_name' => 'Ana Cruz',
        ])
        ->assertRedirect(route('payees.index'));

    $created = Payee::query()->where('name', 'Davao Regional Hospital')->firstOrFail();

    expect($created->signatory_name)->toBe('Ana Cruz')
        ->and($created->payee_type)->toBe('hospital');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'payee.created',
        'subject_id' => $created->id,
        'actor_id' => $manager->id,
    ]);

    $this->actingAs($manager)
        ->from(route('payees.index'))
        ->post(route('payees.store'), [
            'name' => 'Southern Philippines Medical Center',
            'payee_type' => 'burial',
        ])
        ->assertSessionHasErrors('name');

    $this->actingAs($manager)
        ->from(route('payees.index'))
        ->post(route('payees.store'), [
            'name' => 'Other Office',
            'payee_type' => 'school',
        ])
        ->assertSessionHasErrors('payee_type');
});

test('a payee used by an intake is deactivated instead of removed', function () {
    $manager = userWithPermissions(['payees.manage']);
    $payee = Payee::factory()->create();
    Intake::factory()->create(['payee_id' => $payee->id]);

    $this->actingAs($manager)
        ->post(route('payees.deactivate', $payee))
        ->assertRedirect(route('payees.index'));

    expect($payee->refresh()->is_active)->toBeFalse()
        ->and($payee->trashed())->toBeFalse();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'payee.deactivated',
        'subject_id' => $payee->id,
        'actor_id' => $manager->id,
    ]);
});
