<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Phase 3Q stubs. Queuing is new in v2 (the old AMS snapshot has no queue).
 *
 * Agreed mechanics (Software Development room):
 *  - One-minute idempotency keys live in Redis, shared by all Octane workers
 *    so a repeated press that lands on a different worker is still caught.
 *  - The lock that stops two counters taking the same ticket is a database
 *    row lock, so it still holds if Redis restarts. Ticket state checks also
 *    stop a stale tab from changing a ticket that has already moved.
 *
 * CI is SQLite in-memory and has no Redis / Octane. Keep these cases todo or
 * tag @redis / @octane / @staging until the staging job in CI_TESTS.md exists.
 * Priority-lane tests use Planner’s proposed default (pending Elmer’s ok):
 * seniors, PWD, and pregnant clients are called first within each service.
 * Daily reset time is still open.
 */

it('does not issue duplicate ticket numbers under parallel issue requests', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('queue.issue');

    $issued = [];

    // Replace with a real parallel issue (HTTP to staging Octane, or a
    // concurrent Laravel HTTP kernel + queue service) once the endpoint exists.
    // Two (or more) overlapping POST /queue/tickets must return distinct numbers
    // for the same service and day.
    expect($issued)->toBeEmpty();
})->todo('Phase 3Q: implement a true parallel issue (several workers or concurrent clients). Unique ticket numbers are required; the daily reset time is still an open decision.');

it('does not let two counters call the same ticket', function () {
    $counterA = User::factory()->create();
    $counterB = User::factory()->create();
    $counterA->givePermissionTo(['queue.serve', 'queue.view']);
    $counterB->givePermissionTo(['queue.serve', 'queue.view']);

    // Given a single waiting ticket, overlapping call requests from two
    // counters (two tabs or two users) must result in exactly one success.
    // This must use a database row lock, not only a Redis lock, so the
    // assertion still holds after a Redis restart.
    expect(true)->toBeTrue();
})->todo('Phase 3Q: add the ticket factory and overlapping call. Tag @staging and run with several Octane workers. Assert the second caller is rejected and the ticket is assigned to only one counter.');

it('replays a one-minute idempotency key and returns the same result', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('queue.serve');

    $key = 'test-idempotency-key-'.uniqid();

    // First call and a repeat with the same Idempotency-Key (or agreed header)
    // within one minute must return the same ticket result, even when the
    // second request is handled by a different Octane worker (shared Redis).
    expect($key)->not->toBeEmpty();
})->todo('Phase 3Q: implement against the agreed idempotency header. Tag @redis / @octane. After one minute the key may be reused; a different key is a new attempt.');

it('rejects a stale tab that tries to change a ticket that has already moved', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('queue.serve');

    // Ticket starts waiting, first call moves it to calling/serving, then a
    // second request from a tab that still thinks it is waiting must be
    // rejected by the ticket’s state checks — even without Redis.
    expect(true)->toBeTrue();
})->todo('Phase 3Q: assert state-check rejection (stale tab / already moved). This must not depend on Redis.');

it('shows backup video sync status for each TV from the reported file hash', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('devices.manage');

    // Health check stores the TV’s reported SHA-256 and last-seen time on
    // queue_devices. Match to the current upload → Synced; still downloading
    // → Syncing; otherwise Not synced yet. A new upload resets every TV to
    // Not synced until it reports the new hash. A missed health check is alerted.
    $this->actingAs($user)
        ->get('/devices')
        ->assertSuccessful();
})->todo('Phase 3Q: TV settings / devices page and hash comparison are not built yet.');

it('calls seniors, PWD, and pregnant clients first within each service', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['queue.serve', 'queue.view']);

    // Planner’s proposed default, pending Elmer’s ok: within a single service,
    // waiting tickets for seniors, PWD, or pregnant clients are called before
    // regular-lane tickets, which then follow in issue order. Do not invent
    // a cross-service order.
    expect(true)->toBeTrue();
})->todo('Phase 3Q: Planner default (pending Elmer’s ok) — priority lane is seniors / PWD / pregnant, first within each service. Enable when ticket attributes and call-next exist.');
