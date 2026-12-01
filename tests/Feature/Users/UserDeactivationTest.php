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

it('deactivates a user instead of deleting the row', function () {
    $actor = User::factory()->create();
    $actor->givePermissionTo('users.delete');

    $target = User::factory()->create();

    $this->actingAs($actor)
        ->post('/users/'.$target->id.'/deactivate')
        ->assertSuccessful();

    $this->assertDatabaseHas('users', [
        'id' => $target->id,
    ]);

    expect($target->fresh()->deactivated_at)->not->toBeNull();
})->todo('Phase 0: users.delete deactivates; the row remains. Confirm the deactivate route and deactivated_at (or is_active) column.');

it('rejects a hard delete of a user row', function () {
    $actor = User::factory()->create();
    $actor->givePermissionTo('users.delete');

    $target = User::factory()->create();

    $this->actingAs($actor)
        ->delete('/users/'.$target->id)
        ->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $target->id]);
})->todo('Phase 0: there is no hard-delete path for users. If DELETE is routed, it must deactivate or be rejected, never remove the row.');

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
