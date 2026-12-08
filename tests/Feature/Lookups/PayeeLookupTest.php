<?php

use App\Models\Intake;
use App\Models\Payee;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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

test('a manager can upload, replace, and remove a payee logo', function () {
    Storage::fake('public');

    $manager = userWithPermissions(['payees.view', 'payees.manage']);
    $logo = UploadedFile::fake()->image('mark.png', 80, 80);

    $this->actingAs($manager)
        ->post(route('payees.store'), [
            'name' => 'Logo Hospital',
            'payee_type' => 'hospital',
            'logo' => $logo,
        ])
        ->assertRedirect(route('payees.index'));

    $payee = Payee::query()->where('name', 'Logo Hospital')->firstOrFail();

    expect($payee->logo_path)->toStartWith('payee-logos/')
        ->and($payee->logo_path)->toEndWith('.png')
        ->and($payee->logoUrl())->not->toBeNull();

    Storage::disk('public')->assertExists((string) $payee->logo_path);

    $this->actingAs($manager)
        ->from(route('payees.index'))
        ->post(route('payees.store'), [
            'name' => 'Bad Logo Hospital',
            'payee_type' => 'hospital',
            'logo' => UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf'),
        ])
        ->assertSessionHasErrors('logo');

    $replacement = UploadedFile::fake()->image('next.jpg', 64, 64);
    $previous = (string) $payee->logo_path;

    $this->actingAs($manager)
        ->put(route('payees.update', $payee), [
            'name' => 'Logo Hospital',
            'payee_type' => 'hospital',
            'logo' => $replacement,
        ])
        ->assertRedirect(route('payees.index'));

    $payee->refresh();

    expect($payee->logo_path)->not->toBe($previous)
        ->and($payee->logo_path)->toEndWith('.jpg');

    Storage::disk('public')->assertMissing($previous);
    Storage::disk('public')->assertExists((string) $payee->logo_path);

    $this->actingAs($manager)
        ->put(route('payees.update', $payee), [
            'name' => 'Logo Hospital',
            'payee_type' => 'hospital',
            'remove_logo' => true,
        ])
        ->assertRedirect(route('payees.index'));

    $removedPath = (string) $payee->logo_path;
    $payee->refresh();

    expect($payee->logo_path)->toBeNull()
        ->and($payee->logoUrl())->toBeNull();

    Storage::disk('public')->assertMissing($removedPath);
});
