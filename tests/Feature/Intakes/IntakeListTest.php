<?php

use App\Enums\IntakeType;
use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\Client;
use App\Models\FundSource;
use App\Models\Intake;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Support\Carbon;

function intakeListActor(array $permissions = ['intakes.view']): User
{
    return userWithPermissions($permissions);
}

function intakeListClient(array $overrides = []): Client
{
    return Client::factory()->create(array_replace([
        'first_name' => 'Rosalinda',
        'middle_name' => null,
        'last_name' => 'Dela Cruz',
        'suffix' => null,
        'contact_number' => '09170001122',
        'birthdate' => '1977-07-07',
        'street' => 'PRIVACY-STREET-ZX81',
    ], $overrides));
}

it('lists intakes newest first with tab counts and hides personal contact data', function () {
    $actor = intakeListActor();
    $older = Intake::factory()->draft()->create([
        'client_id' => intakeListClient(['first_name' => 'Older', 'last_name' => 'Record'])->id,
    ]);
    $newer = Intake::factory()->forReview()->create([
        'client_id' => intakeListClient()->id,
        'assistance_amount' => '15000.00',
        'intake_type' => IntakeType::GuaranteeLetter,
    ]);
    $older->forceFill(['created_at' => Carbon::parse('2026-01-01 00:00:00')])->save();
    $newer->forceFill([
        'created_at' => Carbon::parse('2026-02-01 00:00:00'),
        'control_number' => 'MED-2026-00042',
    ])->save();

    $response = $this->actingAs($actor)
        ->get(route('intakes.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('intakes/index')
            ->has('intakes.data', 2)
            ->where('intakes.data.0.id', $newer->id)
            ->where('intakes.data.0.control_number', 'MED-2026-00042')
            ->where('intakes.data.0.client_name', 'Rosalinda Dela Cruz')
            ->where('intakes.data.0.amount', '15000.00')
            ->where('intakes.data.0.type', 'Guarantee Letter')
            ->where('intakes.data.0.status', 'For review')
            ->where('intakes.data.0.remark', null)
            ->where('intakes.total', 2)
            ->where('tabCounts.all', 2)
            ->where('tabCounts.draft', 1)
            ->where('tabCounts.for_review', 1)
            ->where('tabCounts.approved', 0)
            ->where('tabCounts.released', 0)
            ->where('tabCounts.returned', 0)
            ->where('filters.per_page', 15)
            ->has('options.types')
            ->has('options.municipalities')
            ->has('options.fund_sources')
            ->missing('intakes.data.0.contact_number')
            ->missing('intakes.data.0.birthdate'));

    $response->assertDontSee('09170001122')
        ->assertDontSee('1977-07-07')
        ->assertDontSee('PRIVACY-STREET-ZX81');
});

it('filters the list by status, search, type, municipality, fund source, and date', function () {
    $actor = intakeListActor();
    $digos = Municipality::factory()->create(['name' => 'Digos City']);
    $bansalan = Municipality::factory()->create(['name' => 'Bansalan']);
    $zone = Barangay::factory()->create(['municipality_id' => $digos->id, 'name' => 'Zone 1']);
    $poblacion = Barangay::factory()->create(['municipality_id' => $bansalan->id, 'name' => 'Poblacion']);
    $general = FundSource::factory()->create(['title' => 'General Fund']);
    $trust = FundSource::factory()->create(['title' => 'Trust Fund']);

    $match = Intake::factory()->approved()->create([
        'client_id' => intakeListClient()->id,
        'barangay_id' => $zone->id,
        'fund_source_id' => $general->id,
        'intake_type' => IntakeType::CashAdvance,
    ]);
    $match->forceFill([
        'control_number' => 'CA-2026-00007',
        'created_at' => Carbon::parse('2026-03-15 04:00:00', 'UTC'),
    ])->save();

    $other = Intake::factory()->draft()->create([
        'client_id' => intakeListClient(['first_name' => 'Pedro', 'last_name' => 'Reyes'])->id,
        'barangay_id' => $poblacion->id,
        'fund_source_id' => $trust->id,
        'intake_type' => IntakeType::Cheque,
    ]);
    $other->forceFill([
        'created_at' => Carbon::parse('2026-03-15 18:00:00', 'UTC'),
    ])->save();

    $this->actingAs($actor)
        ->get(route('intakes.index', ['status' => 'approved']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 1)
            ->where('intakes.data.0.id', $match->id)
            ->where('tabCounts.all', 2)
            ->where('tabCounts.approved', 1)
            ->where('filters.status', 'approved'));

    $this->actingAs($actor)
        ->get(route('intakes.index', ['search' => 'CA-2026-00007']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 1)
            ->where('intakes.data.0.id', $match->id)
            ->where('tabCounts.all', 1));

    $this->actingAs($actor)
        ->get(route('intakes.index', ['search' => 'Reyes']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 1)
            ->where('intakes.data.0.client_name', 'Pedro Reyes'));

    $this->actingAs($actor)
        ->get(route('intakes.index', ['type' => IntakeType::CashAdvance->value]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 1)
            ->where('intakes.data.0.id', $match->id));

    $this->actingAs($actor)
        ->get(route('intakes.index', ['municipality_id' => $digos->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 1)
            ->where('intakes.data.0.client_place', 'Digos City, Zone 1'));

    $this->actingAs($actor)
        ->get(route('intakes.index', ['fund_source_id' => $trust->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 1)
            ->where('intakes.data.0.id', $other->id));

    $this->actingAs($actor)
        ->get(route('intakes.index', [
            'date_from' => '2026-03-15',
            'date_to' => '2026-03-15',
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 1)
            ->where('intakes.data.0.id', $match->id));

    $this->actingAs($actor)
        ->get(route('intakes.index', ['status' => 'not-a-status']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 0)
            ->where('tabCounts.all', 2));
});

it('paginates intakes on the server', function () {
    $actor = intakeListActor();

    foreach (range(1, 16) as $index) {
        $intake = Intake::factory()->forReview()->create();
        $intake->forceFill([
            'created_at' => Carbon::parse('2026-01-01 00:00:00')->addMinutes($index),
            'control_number' => sprintf('MED-2026-%05d', $index),
        ])->save();
    }

    $this->actingAs($actor)
        ->get(route('intakes.index', ['per_page' => 15, 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 1)
            ->where('intakes.total', 16)
            ->where('intakes.current_page', 2)
            ->where('intakes.data.0.control_number', 'MED-2026-00001')
            ->where('filters.per_page', 15));
});

it('sorts intakes by client name', function () {
    $actor = intakeListActor();
    $zoe = Intake::factory()->draft()->create([
        'client_id' => intakeListClient(['first_name' => 'Zoe', 'last_name' => 'Zulu'])->id,
    ]);
    $ana = Intake::factory()->draft()->create([
        'client_id' => intakeListClient(['first_name' => 'Ana', 'last_name' => 'Alpha'])->id,
    ]);

    $this->actingAs($actor)
        ->get(route('intakes.index', ['sort' => 'client', 'direction' => 'asc']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('intakes.data.0.id', $ana->id)
            ->where('intakes.data.1.id', $zoe->id)
            ->where('filters.sort', 'client')
            ->where('filters.direction', 'asc'));
});

it('forbids the intake list without intakes.view', function () {
    $this->actingAs(intakeListActor(['intakes.create']))
        ->get(route('intakes.index'))
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page
            ->component('errors/403')
            ->where('permission', 'intakes.view'));
});

it('streams a csv of the current filters and writes one audit row', function () {
    $actor = intakeListActor(['intakes.export']);
    $kept = Intake::factory()->forReview()->create([
        'client_id' => intakeListClient()->id,
        'intake_type' => IntakeType::GuaranteeLetter,
    ]);
    $kept->forceFill(['control_number' => 'MED-2026-00042'])->save();
    $dropped = Intake::factory()->draft()->create([
        'client_id' => intakeListClient(['first_name' => 'Pedro', 'last_name' => 'Reyes'])->id,
    ]);
    $dropped->forceFill(['control_number' => 'MED-2026-00099'])->save();

    $response = $this->actingAs($actor)
        ->get(route('intakes.export', [
            'status' => 'for_review',
            'per_page' => 1,
        ]));

    $response->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toContain('Control number')
        ->and($csv)->toContain('MED-2026-00042')
        ->and($csv)->toContain('Rosalinda Dela Cruz')
        ->and($csv)->not->toContain('MED-2026-00099')
        ->and($csv)->not->toContain('09170001122')
        ->and($csv)->not->toContain('1977-07-07')
        ->and($csv)->not->toContain('PRIVACY-STREET-ZX81');

    $audit = AuditLog::query()->where('action', 'intake.exported')->first();

    expect($audit)->not->toBeNull()
        ->and($audit?->actor_id)->toBe($actor->id)
        ->and($audit?->subject_id)->toBe($actor->id)
        ->and($audit?->after)->toMatchArray([
            'count' => 1,
            'ids' => [],
        ]);
});

it('exports only the selected ids that match the current filters', function () {
    $actor = intakeListActor(['intakes.export']);
    $first = Intake::factory()->forReview()->create();
    $second = Intake::factory()->forReview()->create();
    $first->forceFill(['control_number' => 'MED-2026-00001'])->save();
    $second->forceFill(['control_number' => 'MED-2026-00002'])->save();

    $csv = $this->actingAs($actor)
        ->get(route('intakes.export', ['ids' => [$first->id]]))
        ->assertOk()
        ->streamedContent();

    expect($csv)->toContain('MED-2026-00001')
        ->and($csv)->not->toContain('MED-2026-00002');
});

it('forbids an export when the user has only intakes.view', function () {
    $this->actingAs(intakeListActor())
        ->get(route('intakes.export'))
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page
            ->component('errors/403')
            ->where('permission', 'intakes.export'));

    expect(AuditLog::query()->where('action', 'intake.exported')->count())->toBe(0);
});
