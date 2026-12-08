<?php

use App\Enums\IntakeType;
use App\Enums\ReportDocument;
use App\Models\Assistance;
use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\Beneficiary;
use App\Models\Client;
use App\Models\FamilyMember;
use App\Models\FundSource;
use App\Models\Intake;
use App\Models\Municipality;
use App\Models\Payee;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\AssistanceSeeder;
use Database\Seeders\SettingSeeder;

beforeEach(function () {
    $this->seed([AssistanceSeeder::class, SettingSeeder::class]);

    foreach ([
        'governor' => 'Hon. Sample Governor',
        'pswd_officer' => 'Sample Welfare Officer',
        'disbursing_officer' => 'Sample Disburser',
        'budget_officer' => 'Sample Budget Officer',
        'accountant' => 'Sample Accountant',
        'treasurer' => 'Sample Treasurer',
    ] as $key => $value) {
        Setting::query()->where('key', $key)->update(['value' => $value]);
    }

    $town = Municipality::factory()->create(['name' => 'City of Testville']);
    $zone = Barangay::factory()->create(['municipality_id' => $town->id, 'name' => 'Zone Uno']);
    $otherTown = Municipality::factory()->create(['name' => 'Bansalan']);
    $otherZone = Barangay::factory()->create(['municipality_id' => $otherTown->id, 'name' => 'Poblacion']);

    $this->client = Client::factory()->create([
        'first_name' => 'Juana',
        'middle_name' => 'Santos',
        'last_name' => 'Example',
        'suffix' => null,
        'street' => 'Purok 1',
        'barangay_id' => $zone->id,
        'contact_number' => '9170000000',
        'birthdate' => '1980-05-05',
        'gender' => 'female',
        'civil_status' => 'married',
        'occupation' => 'Vendor',
    ]);
    $this->beneficiary = Beneficiary::factory()->create([
        'first_name' => 'Pedro',
        'middle_name' => null,
        'last_name' => 'Example',
        'suffix' => 'Jr.',
        'barangay_id' => $otherZone->id,
        'relationship' => 'child',
    ]);
    $this->payee = Payee::factory()->create([
        'name' => 'Testville Provincial Hospital',
        'address' => 'National Highway, City of Testville',
        'signatory_name' => 'Dr. Sample Director',
        'signatory_designation' => 'Chief of Hospital',
    ]);
    $this->fund = FundSource::factory()->create(['title' => 'Crisis Fund 2026', 'code' => '7611-CF']);
    $this->worker = User::factory()->create(['name' => 'Sample Social Worker']);
    $this->approver = User::factory()->create(['name' => 'Sample Approver']);

    $this->makeIntake = fn (IntakeType $type, string $state = 'approved', array $overrides = []): Intake => Intake::factory()->{$state}()->create([
        'intake_type' => $type,
        'client_id' => $this->client->id,
        'beneficiary_id' => $this->beneficiary->id,
        'assistance_id' => Assistance::query()->where('slug', 'hospital')->value('id'),
        'payee_id' => $this->payee->id,
        'fund_source_id' => $this->fund->id,
        'assistance_amount' => '12500.75',
        'processed_by' => $this->worker->id,
        'reviewed_by' => $this->approver->id,
        'control_number' => 'MED-2026-00042',
        ...$overrides,
    ]);
});

function reportViewer(): User
{
    return userWithPermissions(['reports.view']);
}

function reportPrinter(): User
{
    return userWithPermissions(['reports.print']);
}

it('prints the composite packet as an inline 8.5x13 PDF and audits it', function () {
    $intake = ($this->makeIntake)(IntakeType::GuaranteeLetter);
    $printer = reportPrinter();

    $response = $this->actingAs($printer)
        ->get(route('intakes.reports.print', [$intake, ReportDocument::Composite]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->headers->get('Content-Disposition'))->toContain('inline')
        ->toContain('composite-MED-2026-00042.pdf')
        ->and(substr((string) $response->getContent(), 0, 4))->toBe('%PDF')
        ->and((string) $response->getContent())->toContain('/MediaBox [0.000 0.000 612.000 936.000]');

    $audit = AuditLog::query()->where('action', 'report.printed')->sole();

    expect($audit->actor_id)->toBe($printer->id)
        ->and($audit->subject_id)->toBe($intake->id)
        ->and($audit->after)->toBe(['document' => 'composite', 'control_number' => 'MED-2026-00042']);
});

it('downloads the PDF when asked', function () {
    $intake = ($this->makeIntake)(IntakeType::Cheque);

    $response = $this->actingAs(reportPrinter())
        ->get(route('intakes.reports.print', [$intake, ReportDocument::Obr, 'download' => 1]))
        ->assertOk();

    expect($response->headers->get('Content-Disposition'))->toContain('attachment')
        ->toContain('obr-MED-2026-00042.pdf');
});

it('builds the composite packet from the documents of the intake type', function (IntakeType $type, array $views) {
    expect(ReportDocument::Composite->views($type))->toBe($views);
})->with([
    'guarantee letter' => [IntakeType::GuaranteeLetter, ['guarantee', 'intake']],
    'cash' => [IntakeType::CashAdvance, ['cash', 'certificate', 'intake']],
    'cheque' => [IntakeType::Cheque, ['obr', 'disbursement', 'intake']],
]);

it('previews the guarantee letter with the intake data and the officer from settings', function () {
    $intake = ($this->makeIntake)(IntakeType::GuaranteeLetter, overrides: ['approved_at' => '2026-03-04 02:00:00']);

    $this->actingAs(reportViewer())
        ->get(route('intakes.reports.show', [$intake, ReportDocument::Guarantee]))
        ->assertOk()
        ->assertSee('March 4, 2026')
        ->assertSee('MED-2026-00042')
        ->assertSee('Dr. Sample Director')
        ->assertSee('Chief of Hospital')
        ->assertSee('Testville Provincial Hospital')
        ->assertSee('TWELVE THOUSAND FIVE HUNDRED PESOS AND 75/100 ONLY')
        ->assertSee('for the Hospital Bill of the patient', false)
        ->assertSee('Barangay Poblacion, Bansalan, Davao del Sur')
        ->assertSee('Sample Welfare Officer')
        ->assertDontSee('Davsurians');
});

it('previews the certificate with the client address and both signatories from settings', function () {
    $intake = ($this->makeIntake)(IntakeType::CashAdvance);

    $this->actingAs(reportViewer())
        ->get(route('intakes.reports.show', [$intake, ReportDocument::Certificate]))
        ->assertOk()
        ->assertSee('Juana S. Example')
        ->assertSee('Barangay Zone Uno, City of Testville, Davao del Sur')
        ->assertDontSee('Barangay Matti, Digos City')
        ->assertSee('Sample Welfare Officer')
        ->assertSee('Hon. Sample Governor');
});

it('previews the cash form with the fund code, reviewer and disbursing officer', function () {
    $intake = ($this->makeIntake)(IntakeType::CashAdvance);

    $this->actingAs(reportViewer())
        ->get(route('intakes.reports.show', [$intake, ReportDocument::Cash]))
        ->assertOk()
        ->assertSee('MED-2026-00042')
        ->assertSee('Example, Juana S.')
        ->assertSee('7611-CF')
        ->assertSee('₱12,500.75', false)
        ->assertSee('Sample Approver')
        ->assertSee('Sample Disburser')
        ->assertSee('Hon. Sample Governor');
});

it('previews the obligation request and disbursement voucher with the finance signatories', function () {
    $intake = ($this->makeIntake)(IntakeType::Cheque);

    $this->actingAs(reportViewer())
        ->get(route('intakes.reports.show', [$intake, ReportDocument::Obr]))
        ->assertOk()
        ->assertSee('OBLIGATION REQUEST')
        ->assertSee('DISBURSEMENT')
        ->assertSee('7611-CF')
        ->assertSee('12,500.75')
        ->assertSee('Sample Welfare Officer')
        ->assertSee('Sample Budget Officer')
        ->assertSee('Sample Accountant')
        ->assertSee('Sample Treasurer')
        ->assertSee('Hon. Sample Governor')
        ->assertSee('Financial assistance to')
        ->assertDontSee('Payment of Other General Services');
});

it('previews the general intake sheet with the fields the old sheet dropped', function () {
    $intake = ($this->makeIntake)(IntakeType::GuaranteeLetter, 'forReview', [
        'material_assistance' => 'food_pack',
        'disability' => 'physical',
        'intake_record' => ['sheet', 'valid_id'],
    ]);
    FamilyMember::factory()->create([
        'intake_id' => $intake->id,
        'name' => 'Maria Example',
        'gender' => 'female',
        'civil_status' => 'single',
        'relationship' => 'sibling',
    ]);

    $this->actingAs(reportViewer())
        ->get(route('intakes.reports.show', [$intake, ReportDocument::Intake]))
        ->assertOk()
        ->assertSee('GENERAL INTAKE SHEET')
        ->assertSee('MED-2026-00042')
        ->assertSee('09170000000')
        ->assertSee('05/05/1980')
        ->assertSee('Married')
        ->assertSee('Maria Example')
        ->assertSeeInOrder(['Maria Example', 'Female', 'Single', 'Sibling'])
        ->assertSee('Physical')
        ->assertSee('Valid ID')
        ->assertSee('Sample Social Worker')
        ->assertSee('Sample Approver');
});

it('never prints a Draft intake', function (ReportDocument $document) {
    $intake = ($this->makeIntake)(IntakeType::GuaranteeLetter, 'draft');

    $this->actingAs(userWithPermissions(['reports.view', 'reports.print']))
        ->get(route('intakes.reports.show', [$intake, $document]))
        ->assertNotFound();

    $this->get(route('intakes.reports.print', [$intake, $document]))->assertNotFound();
})->with(ReportDocument::cases());

it('prints money documents only once the intake is approved', function () {
    $intake = ($this->makeIntake)(IntakeType::GuaranteeLetter, 'forReview');
    $this->actingAs(reportPrinter());

    $this->get(route('intakes.reports.print', [$intake, ReportDocument::Intake]))->assertOk();
    $this->get(route('intakes.reports.print', [$intake, ReportDocument::Guarantee]))->assertNotFound();
    $this->get(route('intakes.reports.print', [$intake, ReportDocument::Composite]))->assertNotFound();
});

it('prints released intakes', function () {
    $intake = ($this->makeIntake)(IntakeType::CashAdvance, 'released');

    $this->actingAs(reportPrinter())
        ->get(route('intakes.reports.print', [$intake, ReportDocument::Cash]))
        ->assertOk();
});

it('refuses a document that belongs to another intake type', function () {
    $intake = ($this->makeIntake)(IntakeType::GuaranteeLetter);
    $this->actingAs(reportPrinter());

    $this->get(route('intakes.reports.print', [$intake, ReportDocument::Cash]))->assertNotFound();
    $this->get(route('intakes.reports.print', [$intake, ReportDocument::Obr]))->assertNotFound();
});

it('refuses even a Super Admin a document that does not apply', function () {
    $intake = ($this->makeIntake)(IntakeType::GuaranteeLetter, 'draft');
    $this->actingAs(superAdmin())
        ->get(route('intakes.reports.print', [$intake, ReportDocument::Intake]))
        ->assertNotFound();
});

it('separates previewing from printing', function () {
    $intake = ($this->makeIntake)(IntakeType::GuaranteeLetter);

    $this->actingAs(reportViewer())
        ->get(route('intakes.reports.print', [$intake, ReportDocument::Guarantee]))
        ->assertForbidden();

    $this->actingAs(reportPrinter())
        ->get(route('intakes.reports.show', [$intake, ReportDocument::Guarantee]))
        ->assertForbidden();

    $this->actingAs(userWithPermissions(['intakes.view']))
        ->get(route('intakes.reports.show', [$intake, ReportDocument::Guarantee]))
        ->assertForbidden();
});

it('sends guests to login', function () {
    $intake = ($this->makeIntake)(IntakeType::GuaranteeLetter);

    $this->get(route('intakes.reports.show', [$intake, ReportDocument::Guarantee]))->assertRedirect('/login');
    $this->get(route('intakes.reports.print', [$intake, ReportDocument::Guarantee]))->assertRedirect('/login');
    $this->get(route('intakes.reports.print-many', ['ids' => [$intake->id]]))->assertRedirect('/login');
});

it('bulk prints only the selected intakes the document applies to', function () {
    $approved = ($this->makeIntake)(IntakeType::GuaranteeLetter, overrides: ['control_number' => 'MED-2026-00001']);
    $released = ($this->makeIntake)(IntakeType::Cheque, 'released', ['control_number' => 'MED-2026-00002']);
    $draft = ($this->makeIntake)(IntakeType::GuaranteeLetter, 'draft', ['control_number' => null]);
    $pending = ($this->makeIntake)(IntakeType::CashAdvance, 'forReview', ['control_number' => 'MED-2026-00003']);

    $this->actingAs(reportPrinter())
        ->get(route('intakes.reports.print-many', ['ids' => [$approved->id, $released->id, $draft->id, $pending->id]]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect(AuditLog::query()->where('action', 'report.printed')->pluck('subject_id')->sort()->values()->all())
        ->toBe(collect([$approved->id, $released->id])->sort()->values()->all());
});

it('bulk prints intake sheets for any submitted intake', function () {
    $pending = ($this->makeIntake)(IntakeType::CashAdvance, 'forReview');

    $this->actingAs(reportPrinter())
        ->get(route('intakes.reports.print-many', ['ids' => [$pending->id], 'document' => 'intake']))
        ->assertOk();

    expect(AuditLog::query()->where('action', 'report.printed')->value('after'))
        ->toMatchArray(['document' => 'intake']);
});

it('returns with an error when no selected intake can print', function () {
    $draft = ($this->makeIntake)(IntakeType::GuaranteeLetter, 'draft', ['control_number' => null]);

    $this->actingAs(reportPrinter())
        ->from(route('intakes.index'))
        ->get(route('intakes.reports.print-many', ['ids' => [$draft->id]]))
        ->assertRedirect(route('intakes.index'))
        ->assertSessionHas('error');

    expect(AuditLog::query()->where('action', 'report.printed')->count())->toBe(0);
});

it('requires reports.print to bulk print', function () {
    $intake = ($this->makeIntake)(IntakeType::GuaranteeLetter);

    $this->actingAs(userWithPermissions(['reports.view', 'intakes.view']))
        ->get(route('intakes.reports.print-many', ['ids' => [$intake->id]]))
        ->assertForbidden();
});

it('offers each row only the documents it can print', function () {
    $approved = ($this->makeIntake)(IntakeType::GuaranteeLetter, overrides: ['control_number' => 'MED-2026-00001']);
    $pending = ($this->makeIntake)(IntakeType::Cheque, 'forReview', ['control_number' => 'MED-2026-00002']);
    $draft = ($this->makeIntake)(IntakeType::CashAdvance, 'draft', ['control_number' => null]);
    $user = userWithPermissions(['reports.view', 'reports.print', 'intakes.view']);

    $keys = fn (array $documents): array => array_column($documents, 'key');

    $this->actingAs($user)
        ->get(route('reports.index', ['sort' => 'control_number', 'direction' => 'asc']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('intakes.data.0.id', $approved->id)
            ->where('intakes.data.0.documents', fn ($documents) => $keys($documents->all()) === ['intake', 'guarantee', 'composite'])
            ->where('intakes.data.1.documents', fn ($documents) => $keys($documents->all()) === ['intake'])
        );

    $this->get(route('intakes.show', $draft))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('intake.documents', []));

    $this->get(route('intakes.show', $pending))
        ->assertInertia(fn ($page) => $page->where('intake.documents.0.key', 'intake')->has('intake.documents', 1));
});
