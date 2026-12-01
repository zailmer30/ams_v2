<?php

use App\Enums\IntakeStatus;
use App\Models\AuditLog;
use App\Models\Intake;
use App\Models\IntakeStatusHistory;
use App\Models\User;

function intakeWorkflowActor(array $permissions): User
{
    return userWithPermissions($permissions);
}

it('approves a for-review intake and records history and audit', function () {
    $actor = intakeWorkflowActor(['intakes.approve', 'intakes.view']);
    $intake = Intake::factory()->forReview()->create();

    $this->actingAs($actor)
        ->from(route('intakes.show', $intake))
        ->post(route('intakes.approve', $intake))
        ->assertRedirect(route('intakes.show', $intake));

    $fresh = $intake->fresh();

    expect($fresh?->status)->toBe(IntakeStatus::Approved)
        ->and($fresh?->reviewed_by)->toBe($actor->id)
        ->and($fresh?->approved_at)->not->toBeNull();

    $history = IntakeStatusHistory::query()->where('intake_id', $intake->id)->first();

    expect($history?->to_status)->toBe(IntakeStatus::Approved)
        ->and($history?->changed_by)->toBe($actor->id);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'intake.approved',
        'actor_id' => $actor->id,
        'subject_id' => $intake->id,
    ]);
});

it('rejects approve when the intake is not for review or the permission is missing', function () {
    $actor = intakeWorkflowActor(['intakes.approve']);
    $draft = Intake::factory()->draft()->create();

    $this->actingAs($actor)
        ->post(route('intakes.approve', $draft))
        ->assertStatus(422);

    expect($draft->fresh()?->status)->toBe(IntakeStatus::Draft);

    $review = Intake::factory()->forReview()->create();

    $this->actingAs(intakeWorkflowActor(['intakes.view']))
        ->post(route('intakes.approve', $review))
        ->assertForbidden();

    expect($review->fresh()?->status)->toBe(IntakeStatus::ForReview);
});

it('returns a for-review or approved intake only with a remark', function () {
    $actor = intakeWorkflowActor(['intakes.return', 'intakes.view']);
    $review = Intake::factory()->forReview()->create();
    $approved = Intake::factory()->approved()->create();

    $this->actingAs($actor)
        ->from(route('intakes.index'))
        ->post(route('intakes.return', $review), ['remark' => '  Attach the latest statement.  '])
        ->assertRedirect(route('intakes.index'));

    expect($review->fresh()?->status)->toBe(IntakeStatus::Returned)
        ->and(IntakeStatusHistory::query()->where('intake_id', $review->id)->value('remark'))
        ->toBe('Attach the latest statement.');

    $this->actingAs($actor)
        ->post(route('intakes.return', $approved), ['remark' => 'Wrong fund source.'])
        ->assertRedirect();

    expect($approved->fresh()?->status)->toBe(IntakeStatus::Returned);
    expect($approved->fresh()?->approved_at)->toBeNull();
});

it('rejects a return with an empty remark, a long remark, or a final status', function () {
    $actor = intakeWorkflowActor(['intakes.return']);
    $review = Intake::factory()->forReview()->create();
    $released = Intake::factory()->released()->create();
    $draft = Intake::factory()->draft()->create();

    $this->actingAs($actor)
        ->postJson(route('intakes.return', $review), ['remark' => '   '])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('remark');

    expect($review->fresh()?->status)->toBe(IntakeStatus::ForReview);

    $this->actingAs($actor)
        ->postJson(route('intakes.return', $review), ['remark' => str_repeat('a', 501)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('remark');

    $this->actingAs($actor)
        ->post(route('intakes.return', $released), ['remark' => 'Too late.'])
        ->assertStatus(422);

    expect($released->fresh()?->status)->toBe(IntakeStatus::Released);

    $this->actingAs($actor)
        ->post(route('intakes.return', $draft), ['remark' => 'Not submitted.'])
        ->assertStatus(422);

    $this->actingAs(intakeWorkflowActor(['intakes.view']))
        ->post(route('intakes.return', $review), ['remark' => 'No permission.'])
        ->assertForbidden();
});

it('shows status history with the actor and remark', function () {
    $actor = intakeWorkflowActor(['intakes.return', 'intakes.view']);
    $actor->forceFill(['name' => 'Juan Bautista'])->save();
    $intake = Intake::factory()->forReview()->create();

    $this->actingAs($actor)
        ->post(route('intakes.return', $intake), ['remark' => 'Incomplete documents.']);

    $this->actingAs($actor)
        ->get(route('intakes.show', $intake))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('intakes/show')
            ->where('intake.status', 'Returned')
            ->where('intake.return_remark', 'Incomplete documents.')
            ->where('intake.history.0.actor', 'Juan Bautista')
            ->where('intake.history.0.remark', 'Incomplete documents.')
            ->where('intake.history.0.to_status', 'Returned')
            ->where('intake.history.0.from_status', 'For review'));
});

it('releases an approved intake and refuses any other status', function () {
    $actor = intakeWorkflowActor(['intakes.release']);
    $approved = Intake::factory()->approved()->create();
    $review = Intake::factory()->forReview()->create();

    $this->actingAs($actor)
        ->post(route('intakes.release', $approved))
        ->assertRedirect();

    expect($approved->fresh()?->status)->toBe(IntakeStatus::Released);

    $this->actingAs($actor)
        ->post(route('intakes.release', $review))
        ->assertStatus(422);

    expect($review->fresh()?->status)->toBe(IntakeStatus::ForReview);

    $this->actingAs(intakeWorkflowActor(['intakes.view']))
        ->post(route('intakes.release', $approved))
        ->assertForbidden();
});

it('submits a draft from the list without the wizard body', function () {
    $actor = intakeWorkflowActor(['intakes.submit', 'intakes.view']);
    $intake = Intake::factory()->draft()->create(['intake_type' => 'GL']);

    $this->actingAs($actor)
        ->post(route('intakes.submit', $intake))
        ->assertRedirect();

    expect($intake->fresh()?->status)->toBe(IntakeStatus::ForReview)
        ->and($intake->fresh()?->control_number)->not->toBeNull();
});

it('deletes only a draft, including when the actor is super admin', function () {
    $actor = intakeWorkflowActor(['intakes.delete']);
    $draft = Intake::factory()->draft()->create();
    $approved = Intake::factory()->approved()->create();

    $this->actingAs($actor)
        ->delete(route('intakes.destroy', $draft))
        ->assertRedirect(route('intakes.index'));

    $draft->refresh();
    expect($draft->trashed())->toBeTrue();

    $this->actingAs($actor)
        ->delete(route('intakes.destroy', $approved))
        ->assertForbidden();

    $approved->refresh();
    expect($approved->trashed())->toBeFalse();

    $admin = superAdmin();
    $released = Intake::factory()->released()->create();

    $this->actingAs($admin)
        ->delete(route('intakes.destroy', $released))
        ->assertForbidden();

    expect($released->fresh()?->status)->toBe(IntakeStatus::Released);

    $this->actingAs(intakeWorkflowActor(['intakes.view']))
        ->delete(route('intakes.destroy', Intake::factory()->draft()->create()))
        ->assertForbidden();
});

it('bulk approves only for-review intakes and rolls nothing forward when one cannot', function () {
    $actor = intakeWorkflowActor(['intakes.approve']);
    $first = Intake::factory()->forReview()->create();
    $second = Intake::factory()->forReview()->create();
    $draft = Intake::factory()->draft()->create();

    $this->actingAs($actor)
        ->from(route('intakes.index'))
        ->post(route('intakes.bulk-approve'), ['ids' => [$first->id, $second->id]])
        ->assertRedirect(route('intakes.index'));

    expect($first->fresh()?->status)->toBe(IntakeStatus::Approved)
        ->and($second->fresh()?->status)->toBe(IntakeStatus::Approved)
        ->and(AuditLog::query()->where('action', 'intake.approved')->count())->toBe(2);

    $kept = Intake::factory()->forReview()->create();

    $this->actingAs($actor)
        ->post(route('intakes.bulk-approve'), ['ids' => [$kept->id, $draft->id]])
        ->assertStatus(422);

    expect($kept->fresh()?->status)->toBe(IntakeStatus::ForReview)
        ->and($draft->fresh()?->status)->toBe(IntakeStatus::Draft);

    $this->actingAs(intakeWorkflowActor(['intakes.view']))
        ->post(route('intakes.bulk-approve'), ['ids' => [$kept->id]])
        ->assertForbidden();
});

it('bulk deletes drafts and leaves every row when one is not a draft', function () {
    $actor = intakeWorkflowActor(['intakes.delete']);
    $first = Intake::factory()->draft()->create();
    $second = Intake::factory()->draft()->create();
    $approved = Intake::factory()->approved()->create();
    $blocked = Intake::factory()->draft()->create();

    $this->actingAs($actor)
        ->from(route('intakes.index'))
        ->delete(route('intakes.bulk-destroy'), ['ids' => [$first->id, $second->id]])
        ->assertRedirect(route('intakes.index'));

    $first->refresh();
    $second->refresh();
    expect($first->trashed())->toBeTrue()
        ->and($second->trashed())->toBeTrue();

    $this->actingAs($actor)
        ->delete(route('intakes.bulk-destroy'), ['ids' => [$blocked->id, $approved->id]])
        ->assertForbidden();

    $blocked->refresh();
    $approved->refresh();
    expect($blocked->trashed())->toBeFalse()
        ->and($approved->trashed())->toBeFalse();

    $admin = superAdmin();
    $released = Intake::factory()->released()->create();
    $adminDraft = Intake::factory()->draft()->create();

    $this->actingAs($admin)
        ->delete(route('intakes.bulk-destroy'), ['ids' => [$adminDraft->id, $released->id]])
        ->assertForbidden();

    $adminDraft->refresh();
    expect($adminDraft->trashed())->toBeFalse();
});
