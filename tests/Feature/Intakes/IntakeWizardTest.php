<?php

use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use App\Models\Assistance;
use App\Models\Barangay;
use App\Models\Beneficiary;
use App\Models\Client;
use App\Models\FundSource;
use App\Models\Intake;
use App\Models\Municipality;
use App\Models\Payee;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function wizardActor(): User
{
    return userWithPermissions([
        'intakes.view',
        'intakes.create',
        'intakes.edit',
        'intakes.submit',
    ]);
}

/**
 * @return array{municipality: Municipality, barangay: Barangay}
 */
function wizardPlace(): array
{
    $municipality = Municipality::factory()->create(['name' => 'Digos City']);
    $barangay = Barangay::factory()->create([
        'municipality_id' => $municipality->id,
        'name' => 'Matti',
    ]);

    return ['municipality' => $municipality, 'barangay' => $barangay];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function wizardPayload(Municipality $municipality, Barangay $barangay, array $overrides = []): array
{
    return array_replace([
        'client_last_name' => 'Dela Cruz',
        'client_first_name' => 'Rosalinda',
        'client_middle_name' => 'Magbanua',
        'client_gender' => 'female',
        'client_civil_status' => 'married',
        'client_birthdate' => '1980-03-14',
        'client_contact_number' => '917 123 4567',
        'client_municipality_id' => $municipality->id,
        'client_barangay_id' => $barangay->id,
        'client_street' => 'Purok 3, Rizal St.',
        'client_occupation' => 'Market vendor',
        'client_earning' => '8500.00',
        'client_is_beneficiary' => true,
        'family' => [],
        'sub_category' => ['4p\'s'],
        'intake_record' => ['sheet'],
    ], $overrides);
}

it('renders the wizard for a user who can create intakes', function () {
    $place = wizardPlace();
    Barangay::factory()->create([
        'municipality_id' => $place['municipality']->id,
        'is_active' => false,
        'name' => 'Closed',
    ]);

    $this->actingAs(wizardActor())
        ->get('/intakes/create')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('intakes/wizard')
            ->where('intake', null)
            ->where('form.client_is_beneficiary', true)
            ->has('lookups.options.genders')
            ->where('lookups.municipalities.0.barangays', function ($barangays) {
                $names = collect($barangays)->pluck('name');

                return $names->contains('Matti') && ! $names->contains('Closed');
            }));
});

it('forbids the wizard without intakes.create', function () {
    $this->actingAs(userWithPermissions(['intakes.view']))
        ->get('/intakes/create')
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page
            ->component('errors/403')
            ->where('permission', 'intakes.create'));
});

it('saves a draft without a control number and encrypts contact and birthdate', function () {
    $place = wizardPlace();
    $actor = wizardActor();

    $this->actingAs($actor)
        ->post('/intakes', wizardPayload($place['municipality'], $place['barangay']))
        ->assertRedirect();

    $intake = Intake::query()->first();
    expect($intake)->not->toBeNull();
    assert($intake instanceof Intake);
    expect($intake->status)->toBe(IntakeStatus::Draft)
        ->and($intake->control_number)->toBeNull()
        ->and($intake->processed_by)->toBe($actor->id)
        ->and($intake->client->contact_number)->toBe('9171234567')
        ->and($intake->client->birthdate?->toDateString())->toBe('1980-03-14')
        ->and($intake->client->earning)->toBe('8500.00')
        ->and($intake->barangay_id)->toBe($place['barangay']->id)
        ->and($intake->sub_category)->toBe(['4p\'s']);

    $rawContact = DB::table('clients')->where('id', $intake->client_id)->value('contact_number');
    $rawBirthdate = DB::table('clients')->where('id', $intake->client_id)->value('birthdate');
    expect($rawContact)->not->toContain('9171234567')
        ->and($rawBirthdate)->not->toContain('1980-03-14');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'intake.created',
        'actor_id' => $actor->id,
        'subject_id' => $intake->id,
    ]);
});

it('rejects a barangay that is not in the chosen municipality', function () {
    $place = wizardPlace();
    $other = Municipality::factory()->create();
    $foreign = Barangay::factory()->create(['municipality_id' => $other->id]);

    $this->actingAs(wizardActor())
        ->post('/intakes', wizardPayload($place['municipality'], $place['barangay'], [
            'client_barangay_id' => $foreign->id,
        ]))
        ->assertSessionHasErrors('client_barangay_id');

    expect(Intake::query()->count())->toBe(0);
});

it('rejects an inactive barangay', function () {
    $place = wizardPlace();
    $inactive = Barangay::factory()->create([
        'municipality_id' => $place['municipality']->id,
        'is_active' => false,
    ]);

    $this->actingAs(wizardActor())
        ->post('/intakes', wizardPayload($place['municipality'], $place['barangay'], [
            'client_barangay_id' => $inactive->id,
        ]))
        ->assertSessionHasErrors('client_barangay_id');
});

it('stores a separate beneficiary and beneficiary_earnings when the client is not the beneficiary', function () {
    $place = wizardPlace();
    $payload = wizardPayload($place['municipality'], $place['barangay'], [
        'client_is_beneficiary' => false,
        'client_relationship' => 'parent',
        'beneficiary_last_name' => 'Dela Cruz',
        'beneficiary_first_name' => 'Joshua',
        'beneficiary_gender' => 'male',
        'beneficiary_civil_status' => 'single',
        'beneficiary_municipality_id' => $place['municipality']->id,
        'beneficiary_barangay_id' => $place['barangay']->id,
        'beneficiary_earnings' => '1,500.00',
        'family' => [[
            'name' => 'Ramon B. Dela Cruz',
            'gender' => 'Male',
            'civil_status' => 'Married',
            'relationship' => 'Husband',
            'education' => 'high school',
            'occupation' => 'Tricycle driver',
            'income' => '7000',
        ]],
    ]);

    $this->actingAs(wizardActor())
        ->post('/intakes', $payload)
        ->assertRedirect();

    $intake = Intake::query()->with(['beneficiary', 'familyMembers'])->firstOrFail();
    expect($intake->beneficiary)->toBeInstanceOf(Beneficiary::class)
        ->and($intake->beneficiary?->relationship)->toBe('parent')
        ->and($intake->beneficiary?->beneficiary_earnings)->toBe('1500.00')
        ->and($intake->familyMembers)->toHaveCount(1)
        ->and($intake->familyMembers->first()?->education)->toBe('high school')
        ->and($intake->familyMembers->first()?->income)->toBe('7000.00');

    $this->assertDatabaseHas('beneficiaries', [
        'id' => $intake->beneficiary_id,
        'beneficiary_earnings' => 1500,
    ]);
});

it('persists the old assistance fields and updates a draft', function () {
    $place = wizardPlace();
    $actor = wizardActor();
    $assistance = Assistance::factory()->create([
        'description' => 'hospital',
        'problem_presented' => 'Help for $gender $relationship amounting to $bill.',
    ]);
    $fund = FundSource::factory()->create(['title' => 'AICS']);
    $payee = Payee::factory()->create(['payee_type' => 'hospital', 'name' => 'Provincial Hospital']);

    $this->actingAs($actor)->post('/intakes', wizardPayload($place['municipality'], $place['barangay']))->assertRedirect();
    $intake = Intake::query()->firstOrFail();

    $this->actingAs($actor)
        ->put('/intakes/'.$intake->id, wizardPayload($place['municipality'], $place['barangay'], [
            'assistance_id' => $assistance->id,
            'fund_source_id' => $fund->id,
            'payee_id' => $payee->id,
            'assistance_amount' => '15000.00',
            'disability' => 'physical',
            'material_assistance' => 'food_pack',
            'psychosocial_support' => 'first_aid',
            'referral' => 'Barangay captain',
            'intake_type' => 'GL',
            'intake_source' => 'Walk-in',
            'intake_record' => ['sheet', 'valid_id'],
            'details' => [
                'illness' => 'Dengue fever',
                'bill' => '48500.00',
                'date' => '2026-11-01',
                'to' => '2026-11-10',
            ],
            'step' => 'sector',
        ]))
        ->assertRedirect(route('intakes.edit', ['intake' => $intake->id, 'step' => 'sector']));

    $intake->refresh();
    expect($intake->status)->toBe(IntakeStatus::Draft)
        ->and($intake->control_number)->toBeNull()
        ->and($intake->assistance_id)->toBe($assistance->id)
        ->and($intake->fund_source_id)->toBe($fund->id)
        ->and($intake->payee_id)->toBe($payee->id)
        ->and($intake->assistance_amount)->toBe('15000.00')
        ->and($intake->disability)->toBe('physical')
        ->and($intake->material_assistance)->toBe('food_pack')
        ->and($intake->psychosocial_support)->toBe('first_aid')
        ->and($intake->referral)->toBe('Barangay captain')
        ->and($intake->intake_type)->toBe(IntakeType::GuaranteeLetter)
        ->and($intake->intake_record)->toBe(['sheet', 'valid_id'])
        ->and($intake->details['illness'] ?? null)->toBe('Dengue fever')
        ->and($intake->details['payee'] ?? null)->toBe((string) $payee->id);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'intake.updated',
        'actor_id' => $actor->id,
        'subject_id' => $intake->id,
    ]);
});

it('refuses to edit a for review, approved, or released intake', function (string $state) {
    $actor = wizardActor();
    $intake = Intake::factory()->{$state}()->create();
    $place = wizardPlace();

    $this->actingAs($actor)->get('/intakes/'.$intake->id.'/edit')->assertForbidden();
    $this->actingAs($actor)
        ->put('/intakes/'.$intake->id, wizardPayload($place['municipality'], $place['barangay']))
        ->assertForbidden();
})->with(['forReview', 'approved', 'released']);

it('lets an encoder update a returned intake', function () {
    $actor = wizardActor();
    $intake = Intake::factory()->returned()->create();
    $barangay = $intake->client->barangay;
    $municipality = $barangay->municipality;

    $this->actingAs($actor)
        ->put('/intakes/'.$intake->id, wizardPayload($municipality, $barangay, [
            'client_last_name' => 'Corrected',
        ]))
        ->assertRedirect();

    expect($intake->fresh()?->client->last_name)->toBe('Corrected')
        ->and($intake->fresh()?->status)->toBe(IntakeStatus::Returned)
        ->and($intake->fresh()?->control_number)->not->toBeNull();
});

it('submits a draft, assigns the control number, and moves it to for review', function () {
    $place = wizardPlace();
    $actor = wizardActor();

    $this->actingAs($actor)->post('/intakes', wizardPayload($place['municipality'], $place['barangay'], [
        'intake_type' => 'GL',
        'intake_source' => 'Walk-in',
        'intake_record' => ['sheet'],
    ]))->assertRedirect();

    $intake = Intake::query()->firstOrFail();

    $this->actingAs($actor)
        ->post('/intakes/'.$intake->id.'/submit', wizardPayload($place['municipality'], $place['barangay'], [
            'intake_type' => 'GL',
            'intake_source' => 'Walk-in',
            'intake_record' => ['sheet', 'valid_id'],
            'privacy_consent' => true,
        ]))
        ->assertRedirect(route('intakes.show', $intake));

    $intake->refresh();
    expect($intake->status)->toBe(IntakeStatus::ForReview)
        ->and($intake->control_number)->toBe('MED-'.now()->timezone('Asia/Manila')->year.'-00001')
        ->and($intake->statusHistories)->toHaveCount(1);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'intake.submitted',
        'actor_id' => $actor->id,
        'subject_id' => $intake->id,
    ]);

    $this->actingAs($actor)
        ->get('/intakes/'.$intake->id)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('intakes/show')
            ->where('intake.control_number', $intake->control_number)
            ->where('intake.status', 'For review'));
});

it('rejects submit when the mobile number is short or consent is missing', function () {
    $place = wizardPlace();
    $actor = wizardActor();
    $this->actingAs($actor)->post('/intakes', wizardPayload($place['municipality'], $place['barangay']))->assertRedirect();
    $intake = Intake::query()->firstOrFail();

    $this->actingAs($actor)
        ->post('/intakes/'.$intake->id.'/submit', wizardPayload($place['municipality'], $place['barangay'], [
            'client_contact_number' => '917 123 45',
            'intake_type' => 'GL',
            'intake_source' => 'Walk-in',
            'privacy_consent' => false,
        ]))
        ->assertSessionHasErrors(['client_contact_number', 'privacy_consent']);

    expect($intake->fresh()?->status)->toBe(IntakeStatus::Draft)
        ->and($intake->fresh()?->control_number)->toBeNull();
});

it('forbids submit without intakes.submit and does not number the draft', function () {
    $intake = Intake::factory()->draft()->create(['intake_type' => 'GL']);
    $actor = userWithPermissions(['intakes.edit']);

    $this->actingAs($actor)
        ->post('/intakes/'.$intake->id.'/submit')
        ->assertForbidden();

    expect($intake->fresh()?->control_number)->toBeNull()
        ->and($intake->fresh()?->status)->toBe(IntakeStatus::Draft);
});

it('previews assessment text with AssessmentText', function () {
    $assistance = Assistance::factory()->create([
        'description' => 'medicine',
        'problem_presented' => 'The client needs help for $gender $relationship.',
    ]);

    $this->actingAs(wizardActor())
        ->postJson('/intakes/assessment-preview', [
            'assistance_id' => $assistance->id,
            'client_is_beneficiary' => true,
            'client_gender' => 'male',
        ])
        ->assertOk()
        ->assertJsonPath('assessment', fn (string $text): bool => str_contains($text, 'his self'));
});

it('finds a returning client by name and not by an inactive-only lookup', function () {
    $place = wizardPlace();
    $client = Client::factory()->create([
        'first_name' => 'Rosalinda',
        'last_name' => 'Magbanua',
        'barangay_id' => $place['barangay']->id,
    ]);

    $this->actingAs(wizardActor())
        ->get('/intakes/create?client_q=Rosalinda')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('clientMatches.0.id', $client->id)
            ->where('clientMatches.0.last_name', 'Magbanua'));
});
