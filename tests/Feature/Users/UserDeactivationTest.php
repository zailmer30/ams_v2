<?php

use App\Models\Intake;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Users are deactivated, never deleted. users.delete deactivates the row.
 * processed_by and reviewed_by are RESTRICT foreign keys, so a hard delete
 * of a referenced user must fail even if a raw query is attempted.
 */

it('creates a deactivated user from the factory state', function () {
    $user = User::factory()->deactivated()->create();

    expect($user->deactivated_at)->not->toBeNull();
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
    ]);
});

it('deactivates a user instead of deleting the row', function () {
    $actor = userWithPermissions(['users.delete']);
    $target = User::factory()->create();

    $this->actingAs($actor)
        ->post('/users/'.$target->id.'/deactivate')
        ->assertRedirect('/users/'.$target->id.'/edit');

    $this->assertDatabaseHas('users', [
        'id' => $target->id,
    ]);

    expect($target->fresh()->deactivated_at)->not->toBeNull();
});

it('rejects a hard delete of a user row', function () {
    $actor = userWithPermissions(['users.delete']);
    $target = User::factory()->create();

    $this->actingAs($actor)
        ->delete('/users/'.$target->id)
        ->assertStatus(405);

    $this->assertDatabaseHas('users', ['id' => $target->id]);
});

it('rejects deleting a user who is referenced as processed_by or reviewed_by', function () {
    $processor = User::factory()->create();
    $intake = Intake::factory()->create([
        'processed_by' => $processor->id,
        'reviewed_by' => $processor->id,
    ]);

    $deleted = false;

    try {
        $processor->delete();
        $deleted = true;
    } catch (QueryException $exception) {
        expect($exception->getMessage())->toMatch('/restrict|foreign key|integrity/i');
    }

    expect($deleted)->toBeFalse();
    $this->assertDatabaseHas('users', ['id' => $processor->id]);
    $this->assertDatabaseHas('intakes', ['id' => $intake->id]);
})->todo('Phase 2: processed_by and reviewed_by are RESTRICT (not cascade). The old app used onDelete cascade, which would delete intakes. Confirm the table and column names when the schema lands.');
