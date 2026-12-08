<?php

use App\Enums\IntakeType;
use App\Models\Assistance;
use App\Models\Client;
use App\Models\Intake;
use Illuminate\Support\Str;

function reportClient(string $first, string $last): Client
{
    return Client::factory()->create([
        'first_name' => $first,
        'middle_name' => null,
        'last_name' => $last,
        'suffix' => null,
        'contact_number' => '09170005566',
        'birthdate' => '1980-08-08',
        'street' => 'PRIVACY-STREET-RP42',
    ]);
}

it('lists submitted intakes for reports.view and never shows drafts', function () {
    $actor = userWithPermissions(['reports.view']);
    $draft = Intake::factory()->draft()->create([
        'client_id' => reportClient('Draft', 'Only')->id,
    ]);
    $approved = Intake::factory()->approved()->create([
        'client_id' => reportClient('Rosalinda', 'Dela Cruz')->id,
        'intake_type' => IntakeType::GuaranteeLetter,
        'assistance_amount' => '12000.00',
    ]);
    $returned = Intake::factory()->returned()->create();

    $response = $this->actingAs($actor)
        ->get(route('reports.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('reports/index')
            ->has('intakes.data', 2)
            ->where('intakes.total', 2)
            ->where('tabCounts.all', 2)
            ->where('tabCounts.draft', 0)
            ->where('tabCounts.approved', 1)
            ->where('tabCounts.returned', 1)
            ->has('documents', 6)
            ->where('documents.0.key', 'intake')
            ->where('documents.5.key', 'composite')
            ->has('options.types')
            ->where('filters.per_page', 15)
            ->missing('intakes.data.0.contact_number')
            ->missing('intakes.data.0.birthdate'));

    $ids = collect($response->viewData('page')['props']['intakes']['data'])->pluck('id');

    expect($ids)->toContain($approved->id, $returned->id)
        ->not->toContain($draft->id);

    $response->assertDontSee('09170005566')
        ->assertDontSee('1980-08-08')
        ->assertDontSee('PRIVACY-STREET-RP42');
});

it('returns an empty list when the draft tab is requested', function () {
    Intake::factory()->draft()->create();
    Intake::factory()->forReview()->create();

    $this->actingAs(userWithPermissions(['reports.view']))
        ->get(route('reports.index', ['status' => 'draft']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 0)
            ->where('tabCounts.all', 1));
});

it('totals approved and released amounts by intake type', function () {
    Intake::factory()->approved()->create([
        'intake_type' => IntakeType::GuaranteeLetter,
        'assistance_amount' => '10000.50',
    ]);
    Intake::factory()->released()->create([
        'intake_type' => IntakeType::GuaranteeLetter,
        'assistance_amount' => '2500.25',
    ]);
    Intake::factory()->released()->create([
        'intake_type' => IntakeType::CashAdvance,
        'assistance_amount' => '3000.00',
    ]);
    Intake::factory()->forReview()->create([
        'intake_type' => IntakeType::GuaranteeLetter,
        'assistance_amount' => '99999.00',
    ]);
    Intake::factory()->returned()->create([
        'intake_type' => IntakeType::Cheque,
        'assistance_amount' => '88888.00',
    ]);
    Intake::factory()->draft()->create([
        'intake_type' => IntakeType::Cheque,
        'assistance_amount' => '77777.00',
    ]);

    $this->actingAs(userWithPermissions(['reports.view']))
        ->get(route('reports.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('byType', 3)
            ->where('byType.0.key', 'GL')
            ->where('byType.0.count', 2)
            ->where('byType.0.amount', '12500.75')
            ->where('byType.1.key', 'CA')
            ->where('byType.1.count', 1)
            ->where('byType.1.amount', '3000.00')
            ->where('byType.2.key', 'Cheque')
            ->where('byType.2.count', 0)
            ->where('byType.2.amount', '0.00'));
});

it('applies the type filter to the list and the type totals', function () {
    $gl = Intake::factory()->approved()->create([
        'intake_type' => IntakeType::GuaranteeLetter,
        'assistance_amount' => '5000.00',
    ]);
    Intake::factory()->approved()->create([
        'intake_type' => IntakeType::CashAdvance,
        'assistance_amount' => '7000.00',
    ]);

    $this->actingAs(userWithPermissions(['reports.view']))
        ->get(route('reports.index', ['type' => IntakeType::GuaranteeLetter->value]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 1)
            ->where('intakes.data.0.id', $gl->id)
            ->where('filters.type', 'GL')
            ->where('byType.0.amount', '5000.00')
            ->where('byType.1.amount', '0.00'));
});

it('filters the list, tab counts, and type totals by assistance', function () {
    $burial = Assistance::factory()->create([
        'name' => 'Burial Assistance',
        'slug' => 'burial-report-filter',
        'description' => 'burial',
        'is_active' => true,
    ]);
    $hospital = Assistance::factory()->create([
        'name' => 'Hospital Bill',
        'slug' => 'hospital-report-filter',
        'description' => 'hospital',
        'is_active' => true,
    ]);
    Assistance::factory()->create([
        'name' => 'Closed Assistance',
        'slug' => 'closed-report-filter',
        'description' => 'medicine',
        'is_active' => false,
    ]);

    $burialIntake = Intake::factory()->approved()->create([
        'client_id' => reportClient('Burial', 'Client')->id,
        'assistance_id' => $burial->id,
        'intake_type' => IntakeType::GuaranteeLetter,
        'assistance_amount' => '4000.00',
    ]);
    $hospitalIntake = Intake::factory()->approved()->create([
        'client_id' => reportClient('Hospital', 'Client')->id,
        'assistance_id' => $hospital->id,
        'intake_type' => IntakeType::CashAdvance,
        'assistance_amount' => '9000.00',
    ]);

    $response = $this->actingAs(userWithPermissions(['reports.view']))
        ->get(route('reports.index', ['assistance_id' => $burial->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 1)
            ->where('intakes.data.0.id', $burialIntake->id)
            ->where('filters.assistance_id', $burial->id)
            ->where('tabCounts.all', 1)
            ->where('tabCounts.approved', 1)
            ->where('tabCounts.for_review', 0)
            ->where('byType.0.key', 'GL')
            ->where('byType.0.count', 1)
            ->where('byType.0.amount', '4000.00')
            ->where('byType.1.key', 'CA')
            ->where('byType.1.count', 0)
            ->where('byType.1.amount', '0.00')
            ->where('options.assistances', [
                ['id' => $burial->id, 'name' => 'Burial Assistance'],
                ['id' => $hospital->id, 'name' => 'Hospital Bill'],
            ]));

    $ids = collect($response->viewData('page')['props']['intakes']['data'])->pluck('id');

    expect($ids)->toContain($burialIntake->id)->not->toContain($hospitalIntake->id);
});

it('returns no reports for an invalid or unknown assistance id', function () {
    Intake::factory()->approved()->create();

    $this->actingAs(userWithPermissions(['reports.view']))
        ->get(route('reports.index', ['assistance_id' => 'not-a-ulid']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 0)
            ->where('filters.assistance_id', 'not-a-ulid')
            ->where('tabCounts.all', 0)
            ->where('byType.0.count', 0));

    $this->get(route('reports.index', ['assistance_id' => (string) Str::ulid()]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('intakes.data', 0)
            ->where('tabCounts.all', 0)
            ->where('byType.0.count', 0));
});

it('denies the reports page without reports.view, even with intakes.view or reports.print', function (array $permissions) {
    $this->actingAs(userWithPermissions($permissions))
        ->get(route('reports.index'))
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page
            ->component('errors/403')
            ->where('permission', 'reports.view'));
})->with([
    'intakes.view only' => [['intakes.view']],
    'reports.print only' => [['reports.print']],
]);

it('redirects guests from the reports page to login', function () {
    $this->get(route('reports.index'))->assertRedirect('/login');
});
