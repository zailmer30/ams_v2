<?php

use App\Models\Intake;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

require_once dirname(__DIR__, 2).'/Support/helpers.php';

/*
 * Dataset-driven allow/deny matrix. The permission list and route map live in
 * tests/Support/PermissionMap.php. New permissions must be added there with
 * at least one route, or the completeness tests fail. Do not add one-off
 * permission tests that are not generated from that list.
 *
 * Built routes (dashboard, users, roles, audit) run allow, deny, no-role, and
 * guest cases. Everything else stays todo until that route exists.
 * GET /settings is the starter-kit profile redirect and is not in the live set.
 */

it('lists unique module.action permission names', function () {
    $permissions = amsPermissionMap()['permissions'];

    expect($permissions)->not->toBeEmpty();
    expect($permissions)->toEqual(array_values(array_unique($permissions)));

    foreach ($permissions as $permission) {
        expect($permission)->toMatch('/^[a-z0-9_]+\.[a-z0-9_]+$/');
    }
});

it('does not include retired permission names from the earlier draft', function () {
    $permissions = amsPermissionMap()['permissions'];

    foreach (['users.manage', 'roles.manage', 'queue.call', 'queue.manage'] as $retired) {
        expect($permissions)->not->toContain($retired);
    }
});

it('maps every permission to at least one route', function () {
    $map = amsPermissionMap();
    $mapped = [];

    foreach ($map['routes'] as $route) {
        $mapped[$route['permission']] = true;
        expect($map['permissions'])->toContain($route['permission']);
        expect($route['method'])->toBeIn(['GET', 'POST', 'PUT', 'PATCH', 'DELETE']);
        expect($route['uri'])->toStartWith('/');
    }

    foreach ($map['permissions'] as $permission) {
        // Pest 4's toHaveKey($key, $value) treats the second argument as the
        // expected value. Pass the explanation as the named message instead.
        expect($mapped)->toHaveKey($permission, message: "Permission [{$permission}] has no entry in PermissionMap routes.");
    }
});

it('allows a user who has only the required permission on a built route', function (array $route) {
    [$uri, $payload] = amsMaterializeRoute($route);
    $user = userWithPermissions([$route['permission']]);
    $method = strtolower($route['method']);

    $response = $this->actingAs($user)->{$method}($uri, $payload);

    expect($response->isForbidden())->toBeFalse();
    expect(in_array($response->status(), [200, 201, 204, 302, 303], true))->toBeTrue();
})->with(amsPermissionRouteDataset(true));

it('denies an authenticated user who lacks the required permission on a built route', function (array $route) {
    [$uri, $payload] = amsMaterializeRoute($route);
    $user = User::factory()->create();
    expect($user->getAllPermissions())->toBeEmpty();

    $method = strtolower($route['method']);

    $this->actingAs($user)
        ->{$method}($uri, $payload)
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page
            ->component('errors/403')
            ->where('permission', $route['permission']));
})->with(amsPermissionRouteDataset(true));

it('denies a user with no role on every built route', function (array $route) {
    [$uri, $payload] = amsMaterializeRoute($route);
    $user = User::factory()->create();
    expect($user->roles)->toBeEmpty();

    $method = strtolower($route['method']);

    $this->actingAs($user)
        ->{$method}($uri, $payload)
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page->component('errors/403'));
})->with(amsPermissionRouteDataset(true));

it('redirects guests to login on every built route', function (array $route) {
    [$uri, $payload] = amsMaterializeRoute($route);
    $method = strtolower($route['method']);

    $this->{$method}($uri, $payload)->assertRedirect('/login');
})->with(amsPermissionRouteDataset(true));

it('allows a user who has only the required permission', function (array $route) {
    $user = User::factory()->create();
    $user->givePermissionTo($route['permission']);

    $uri = amsReplaceRouteParams($route['uri']);
    $method = strtolower($route['method']);
    $payload = $route['payload'] ?? [];

    $response = $this->actingAs($user)->{$method}($uri, $payload);

    expect($response->isForbidden())->toBeFalse();
    expect(in_array($response->status(), [200, 201, 204, 302, 303], true))->toBeTrue();
})->with(amsPermissionRouteDataset(false))->todo('Enable each row when its v2 route is registered. Still check the permission name, never a role name. Replace {intake}/{ticket}/{user} placeholders with factories (needs key on the map).');

it('denies an authenticated user who lacks the required permission', function (array $route) {
    $user = User::factory()->create();
    // Authenticated, no roles, no permissions.
    expect($user->getAllPermissions())->toBeEmpty();

    $uri = amsReplaceRouteParams($route['uri']);
    $method = strtolower($route['method']);
    $payload = $route['payload'] ?? [];

    $this->actingAs($user)
        ->{$method}($uri, $payload)
        ->assertForbidden();
})->with(amsPermissionRouteDataset(false))->todo('Enable each row when its v2 route is registered. Every mapped route must have this deny case.');

it('denies a user with no role on every mapped route', function (array $route) {
    $user = User::factory()->create();
    expect($user->roles)->toBeEmpty();

    $uri = amsReplaceRouteParams($route['uri']);
    $method = strtolower($route['method']);
    $payload = $route['payload'] ?? [];

    $this->actingAs($user)
        ->{$method}($uri, $payload)
        ->assertForbidden();
})->with(amsPermissionRouteDataset(false))->todo('Enable when protected routes exist. A user with no role must receive 403, not an empty 200. GET /settings stays here: it redirects to the profile page and is not gated by settings.manage.');

it('redirects guests to login on every mapped route', function (array $route) {
    $uri = amsReplaceRouteParams($route['uri']);
    $method = strtolower($route['method']);
    $payload = $route['payload'] ?? [];

    $this->{$method}($uri, $payload)->assertRedirect('/login');
})->with(amsPermissionRouteDataset(false))->todo('Enable when protected routes exist. Report routes must never be public (old app exposed /intake,/guarantee,/certificate,/cash,/obr,/composite).');

it('redirects guests to login on each of the six legacy report paths', function (string $path) {
    $this->get($path)->assertRedirect('/login');
})->with(amsLegacyReportPathDataset())->todo('Enable when report routes exist. The old app left /intake, /guarantee, /certificate, /cash, /obr, and /composite public. v2 must require a login plus reports.view or reports.print, and must not print GeneralIntake::latest().');

it('denies an authenticated user without reports.view or reports.print on each legacy report path', function (string $path) {
    $user = User::factory()->create();
    expect($user->getAllPermissions())->toBeEmpty();

    $this->actingAs($user)
        ->get($path)
        ->assertForbidden();
})->with(amsLegacyReportPathDataset())->todo('Enable when report routes exist. A logged-in user without reports.view or reports.print must get 403 on these paths, whether they remain as aliases or are redirected.');

it('allows a bulk intake export only when the user has intakes.export', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('intakes.export');

    $this->actingAs($user)
        ->post('/intakes/export')
        ->assertSuccessful();
})->todo('Enable when the export route exists. Confirm the method and URI against Backend, then remove todo.');

it('denies a bulk intake export when the user has only intakes.view', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('intakes.view');

    $this->actingAs($user)
        ->post('/intakes/export')
        ->assertForbidden();
})->todo('Data Privacy Act: exports hold personal data in bulk, so intakes.view alone must not be enough. Enable when the export route exists.');

it('allows Generate PDF when the user has reports.print', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('reports.print');
    $intake = Intake::factory()->create();

    $this->actingAs($user)
        ->post("/intakes/{$intake->id}/reports/generate")
        ->assertSuccessful();
})->todo('Enable when the intake Generate PDF action exists. It must check reports.print, not intakes.view.');

it('denies Generate PDF when the user has only intakes.view or only reports.view', function () {
    $intake = Intake::factory()->create();

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('intakes.view');
    $this->actingAs($viewer)
        ->post("/intakes/{$intake->id}/reports/generate")
        ->assertForbidden();

    $previewer = User::factory()->create();
    $previewer->givePermissionTo('reports.view');
    $this->actingAs($previewer)
        ->post("/intakes/{$intake->id}/reports/generate")
        ->assertForbidden();
})->todo('Enable when Generate PDF exists. Neither intakes.view nor reports.view alone is enough; the action requires reports.print.');
