<?php

use App\Models\Barangay;
use App\Models\Client;
use App\Models\Municipality;
use Illuminate\Support\Facades\Http;

test('municipalities and their barangays can be managed', function () {
    $viewer = userWithPermissions(['municipalities.view']);
    $manager = userWithPermissions(['municipalities.view', 'municipalities.manage']);
    $municipality = Municipality::factory()->create([
        'name' => 'Bansalan',
        'psgc_code' => '1102401000',
    ]);
    $barangay = Barangay::factory()->create([
        'municipality_id' => $municipality->id,
        'name' => 'Alegre',
        'psgc_code' => '1102401001',
    ]);
    $other = Barangay::factory()->create();

    $this->actingAs($viewer)
        ->get(route('municipalities.index', ['search' => 'Bansalan']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('municipalities/index')
            ->has('municipalities.data', 1)
            ->where('municipalities.data.0.barangay_count', 1)
        );

    $this->actingAs($viewer)
        ->get(route('municipalities.show', $municipality))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('municipalities/show')
            ->where('municipality.name', 'Bansalan')
            ->has('barangays.data', 1)
            ->where('barangays.data.0.id', $barangay->id)
        );

    $this->actingAs($viewer)
        ->post(route('municipalities.store'), [
            'name' => 'Blocked',
            'psgc_code' => '1102401999',
        ])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->post(route('municipalities.barangays.store', $municipality), [
            'name' => 'Blocked barangay',
        ])
        ->assertForbidden();

    $this->actingAs($manager)
        ->put(route('municipalities.barangays.update', [$municipality, $other]), [
            'name' => 'Moved',
            'psgc_code' => '1102499999',
        ])
        ->assertNotFound();

    $this->actingAs($manager)
        ->put(route('municipalities.barangays.update', [$municipality, $barangay]), [
            'name' => 'Alegre Proper',
            'psgc_code' => '1102401001',
        ])
        ->assertRedirect(route('municipalities.show', $municipality));

    expect($barangay->refresh()->name)->toBe('Alegre Proper');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'barangay.updated',
        'subject_id' => $barangay->id,
        'actor_id' => $manager->id,
    ]);
});

test('a municipality with barangays is deactivated and an unused one is removed', function () {
    $manager = userWithPermissions(['municipalities.manage']);
    $used = Municipality::factory()->create();
    Barangay::factory()->create(['municipality_id' => $used->id]);
    $unused = Municipality::factory()->create();

    $this->actingAs($manager)
        ->post(route('municipalities.deactivate', $used))
        ->assertRedirect(route('municipalities.index'));

    expect($used->refresh()->is_active)->toBeFalse()
        ->and($used->trashed())->toBeFalse();

    $this->actingAs($manager)
        ->post(route('municipalities.deactivate', $unused))
        ->assertRedirect(route('municipalities.index'));

    expect(Municipality::withTrashed()->find($unused->id)?->trashed())->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'municipality.deactivated',
        'subject_id' => $used->id,
        'actor_id' => $manager->id,
    ]);
});

test('a barangay used by a client is deactivated instead of removed', function () {
    $manager = userWithPermissions(['municipalities.manage']);
    $municipality = Municipality::factory()->create();
    $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
    Client::factory()->create(['barangay_id' => $barangay->id]);

    $this->actingAs($manager)
        ->post(route('municipalities.barangays.deactivate', [$municipality, $barangay]))
        ->assertRedirect(route('municipalities.show', $municipality));

    expect($barangay->refresh()->is_active)->toBeFalse()
        ->and($barangay->trashed())->toBeFalse();
});

test('psgc fetch upserts barangays by code and does not restore retired rows', function () {
    $manager = userWithPermissions(['municipalities.view', 'municipalities.manage']);
    $viewer = userWithPermissions(['municipalities.view']);
    $municipality = Municipality::factory()->create([
        'name' => 'Bansalan',
        'psgc_code' => '1102401000',
    ]);
    $inactive = Barangay::factory()->create([
        'municipality_id' => $municipality->id,
        'name' => 'Old Alta Vista',
        'psgc_code' => '1102401002',
        'is_active' => false,
    ]);
    $removed = Barangay::factory()->create([
        'municipality_id' => $municipality->id,
        'name' => 'Old Anonang',
        'psgc_code' => '1102401003',
    ]);
    $removed->delete();

    Http::preventStrayRequests();
    Http::fake([
        'https://psgc.gitlab.io/api/municipalities/112401000/barangays/' => Http::response([
            ['code' => '112401001', 'name' => 'Alegre', 'psgc10DigitCode' => '1102401001'],
            ['code' => '112401002', 'name' => 'Alta Vista', 'psgc10DigitCode' => '1102401002'],
            ['code' => '112401003', 'name' => 'Anonang', 'psgc10DigitCode' => '1102401003'],
        ]),
    ]);

    $this->actingAs($viewer)
        ->post(route('municipalities.barangays.fetch', $municipality))
        ->assertForbidden();

    Http::assertNothingSent();

    $this->actingAs($manager)
        ->post(route('municipalities.barangays.fetch', $municipality))
        ->assertRedirect(route('municipalities.show', $municipality))
        ->assertSessionHas('success');

    expect(Barangay::query()->where('psgc_code', '1102401001')->value('name'))->toBe('Alegre')
        ->and(Barangay::query()->where('psgc_code', '1102401001')->count())->toBe(1)
        ->and($inactive->refresh()->is_active)->toBeFalse()
        ->and($inactive->name)->toBe('Alta Vista')
        ->and(Barangay::withTrashed()->find($removed->id)?->trashed())->toBeTrue()
        ->and(Barangay::withTrashed()->find($removed->id)?->name)->toBe('Anonang');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'barangay.created',
        'actor_id' => $manager->id,
    ]);

    Http::fake([
        'https://psgc.gitlab.io/api/municipalities/112401000/barangays/' => Http::response([
            ['code' => '112401001', 'name' => 'Alegre', 'psgc10DigitCode' => '1102401001'],
            ['code' => '112401002', 'name' => 'Alta Vista', 'psgc10DigitCode' => '1102401002'],
            ['code' => '112401003', 'name' => 'Anonang', 'psgc10DigitCode' => '1102401003'],
        ]),
    ]);

    $this->actingAs($manager)
        ->post(route('municipalities.barangays.fetch', $municipality))
        ->assertRedirect(route('municipalities.show', $municipality));

    expect(Barangay::withTrashed()->where('municipality_id', $municipality->id)->count())->toBe(3);
});

test('psgc fetch uses the cities endpoint when the municipality code is a city', function () {
    $manager = userWithPermissions(['municipalities.manage']);
    $city = Municipality::factory()->create([
        'name' => 'City of Digos',
        'psgc_code' => '1102403000',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'https://psgc.gitlab.io/api/municipalities/112403000/barangays/' => Http::response('', 404),
        'https://psgc.gitlab.io/api/cities/112403000/barangays/' => Http::response([
            ['code' => '112403001', 'name' => 'Aplaya', 'psgc10DigitCode' => '1102403001'],
        ]),
    ]);

    $this->actingAs($manager)
        ->post(route('municipalities.barangays.fetch', $city))
        ->assertRedirect(route('municipalities.show', $city))
        ->assertSessionHas('success');

    expect(Barangay::query()->where('municipality_id', $city->id)->where('psgc_code', '1102403001')->value('name'))->toBe('Aplaya');
});

test('psgc fetch does not move a barangay that belongs to another municipality', function () {
    $manager = userWithPermissions(['municipalities.manage']);
    $target = Municipality::factory()->create(['psgc_code' => '1102401000']);
    $owner = Municipality::factory()->create();
    $barangay = Barangay::factory()->create([
        'municipality_id' => $owner->id,
        'name' => 'Kept',
        'psgc_code' => '1102401001',
    ]);

    Http::fake([
        'https://psgc.gitlab.io/api/municipalities/112401000/barangays/' => Http::response([
            ['code' => '112401001', 'name' => 'Alegre', 'psgc10DigitCode' => '1102401001'],
        ]),
    ]);

    $this->actingAs($manager)
        ->post(route('municipalities.barangays.fetch', $target))
        ->assertRedirect();

    expect($barangay->refresh()->municipality_id)->toBe($owner->id)
        ->and($barangay->name)->toBe('Kept')
        ->and(Barangay::query()->where('municipality_id', $target->id)->count())->toBe(0);
});

test('psgc fetch reports a failure and does not write barangays', function () {
    $manager = userWithPermissions(['municipalities.manage']);
    $municipality = Municipality::factory()->create(['psgc_code' => '1102401000']);

    Http::fake([
        'https://psgc.gitlab.io/api/municipalities/112401000/barangays/' => Http::response('down', 500),
    ]);

    $this->actingAs($manager)
        ->post(route('municipalities.barangays.fetch', $municipality))
        ->assertRedirect(route('municipalities.show', $municipality))
        ->assertSessionHas('error');

    expect(Barangay::query()->where('municipality_id', $municipality->id)->count())->toBe(0);
    $this->assertDatabaseMissing('audit_logs', ['action' => 'barangay.created']);
});

test('psgc fetch requires a stored code', function () {
    $manager = userWithPermissions(['municipalities.manage']);
    $municipality = Municipality::factory()->create(['psgc_code' => null]);

    Http::fake();

    $this->actingAs($manager)
        ->post(route('municipalities.barangays.fetch', $municipality))
        ->assertRedirect(route('municipalities.show', $municipality))
        ->assertSessionHas('error', 'Add a PSGC code before fetching barangays.');

    Http::assertNothingSent();
});
