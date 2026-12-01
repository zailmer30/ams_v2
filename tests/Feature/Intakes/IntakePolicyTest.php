<?php

use App\Models\Intake;

it('allows viewing intakes with intakes.view', function () {
    $user = userWithPermissions(['intakes.view']);
    $intake = Intake::factory()->draft()->create();

    expect($user->can('viewAny', Intake::class))->toBeTrue()
        ->and($user->can('view', $intake))->toBeTrue();
});

it('denies viewing intakes without intakes.view', function () {
    $user = userWithPermissions(['intakes.create']);
    $intake = Intake::factory()->draft()->create();

    expect($user->can('viewAny', Intake::class))->toBeFalse()
        ->and($user->can('view', $intake))->toBeFalse();
});

it('allows creating intakes with intakes.create', function () {
    $user = userWithPermissions(['intakes.create']);

    expect($user->can('create', Intake::class))->toBeTrue();
});

it('allows updating draft and returned intakes with intakes.edit', function () {
    $user = userWithPermissions(['intakes.edit']);

    expect($user->can('update', Intake::factory()->draft()->create()))->toBeTrue()
        ->and($user->can('update', Intake::factory()->returned()->create()))->toBeTrue();
});

it('denies updating for-review approved and released intakes even with intakes.edit', function () {
    $user = userWithPermissions(['intakes.edit']);

    expect($user->can('update', Intake::factory()->forReview()->create()))->toBeFalse()
        ->and($user->can('update', Intake::factory()->approved()->create()))->toBeFalse()
        ->and($user->can('update', Intake::factory()->released()->create()))->toBeFalse();
});

it('denies updating a draft without intakes.edit', function () {
    $user = userWithPermissions(['intakes.view']);

    expect($user->can('update', Intake::factory()->draft()->create()))->toBeFalse();
});

it('allows deleting a draft with intakes.delete and denies non-drafts', function () {
    $user = userWithPermissions(['intakes.delete']);

    expect($user->can('delete', Intake::factory()->draft()->create()))->toBeTrue()
        ->and($user->can('delete', Intake::factory()->forReview()->create()))->toBeFalse()
        ->and($user->can('delete', Intake::factory()->approved()->create()))->toBeFalse()
        ->and($user->can('delete', Intake::factory()->released()->create()))->toBeFalse()
        ->and($user->can('delete', Intake::factory()->returned()->create()))->toBeFalse();
});

it('does not let super admin update a released intake or delete a non-draft', function () {
    $admin = superAdmin();

    expect($admin->can('intakes.edit'))->toBeTrue()
        ->and($admin->can('intakes.delete'))->toBeTrue()
        ->and($admin->can('update', Intake::factory()->draft()->create()))->toBeTrue()
        ->and($admin->can('update', Intake::factory()->released()->create()))->toBeFalse()
        ->and($admin->can('delete', Intake::factory()->draft()->create()))->toBeTrue()
        ->and($admin->can('delete', Intake::factory()->approved()->create()))->toBeFalse();
});
