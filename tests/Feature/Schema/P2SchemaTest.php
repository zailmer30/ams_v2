<?php

use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use App\Models\Beneficiary;
use App\Models\Client;
use App\Models\FamilyMember;
use App\Models\FundSource;
use App\Models\Intake;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('round-trips amounts as decimal 12,2', function () {
    $client = Client::factory()->create(['earning' => '1234.50']);
    $beneficiary = Beneficiary::factory()->create(['beneficiary_earnings' => '1234.50']);
    $intake = Intake::factory()->create(['assistance_amount' => '1234.50']);
    $member = FamilyMember::factory()->create(['income' => '1234.50']);

    expect($client->fresh()->earning)->toBe('1234.50')
        ->and($beneficiary->fresh()->beneficiary_earnings)->toBe('1234.50')
        ->and($intake->fresh()->assistance_amount)->toBe('1234.50')
        ->and($member->fresh()->income)->toBe('1234.50');

    $amountType = collect(Schema::getColumns('intakes'))->firstWhere('name', 'assistance_amount');
    $earningsType = collect(Schema::getColumns('beneficiaries'))->firstWhere('name', 'beneficiary_earnings');

    expect(strtolower((string) ($amountType['type_name'] ?? $amountType['type'] ?? '')))->toBeIn(['decimal', 'numeric']);
    expect(strtolower((string) ($earningsType['type_name'] ?? $earningsType['type'] ?? '')))->toBeIn(['decimal', 'numeric']);
});

it('uses beneficiary_earnings as the beneficiary earnings column', function () {
    expect(Schema::hasColumn('beneficiaries', 'beneficiary_earnings'))->toBeTrue()
        ->and(Schema::hasColumn('beneficiaries', 'beneficiary_earning'))->toBeFalse()
        ->and(Schema::hasColumn('intakes', 'beneficiary_earnings'))->toBeFalse()
        ->and(Schema::hasColumn('intakes', 'beneficiary_earning'))->toBeFalse();
});

it('does not store budget-like columns on fund_sources', function () {
    expect(Schema::getColumnListing('fund_sources'))->toEqualCanonicalizing([
        'id',
        'title',
        'code',
        'is_active',
        'created_at',
        'updated_at',
        'deleted_at',
    ]);

    $columns = Schema::getColumnListing('fund_sources');

    foreach (['budget', 'amount', 'allocation', 'appropriation', 'balance'] as $forbidden) {
        expect($columns)->not->toContain($forbidden);
    }

    FundSource::factory()->create([
        'title' => 'Sample Fund',
        'code' => 'SF-001',
    ]);
});

it('does not store contact numbers or birthdates in plaintext', function () {
    $contact = '09171234567';
    $birthdate = '1990-05-15';

    $client = Client::factory()->create([
        'last_name' => 'Santos',
        'contact_number' => $contact,
        'birthdate' => $birthdate,
    ]);

    $raw = DB::table('clients')->where('id', $client->id)->first();

    expect($raw)->not->toBeNull()
        ->and($raw->contact_number)->not->toBe($contact)
        ->and($raw->contact_number)->not->toContain($contact)
        ->and($raw->birthdate)->not->toBe($birthdate)
        ->and($raw->birthdate)->not->toContain('1990-05-15')
        ->and($raw->last_name)->toBe('Santos');

    $fresh = $client->fresh();

    expect($fresh->contact_number)->toBe($contact)
        ->and($fresh->birthdate?->toDateString())->toBe($birthdate);

    $beneficiary = Beneficiary::factory()->create([
        'contact_number' => $contact,
        'birthdate' => $birthdate,
    ]);

    $rawBeneficiary = DB::table('beneficiaries')->where('id', $beneficiary->id)->first();

    expect($rawBeneficiary->contact_number)->not->toBe($contact)
        ->and($rawBeneficiary->birthdate)->not->toBe($birthdate)
        ->and($beneficiary->fresh()->contact_number)->toBe($contact);
});

it('casts intake status and type from the old AMS stored values', function () {
    $intake = Intake::factory()->create([
        'status' => IntakeStatus::Draft,
        'intake_type' => IntakeType::GuaranteeLetter,
    ]);

    expect($intake->fresh()->status)->toBe(IntakeStatus::Draft)
        ->and($intake->fresh()->status->label())->toBe('Draft')
        ->and($intake->fresh()->intake_type)->toBe(IntakeType::GuaranteeLetter)
        ->and($intake->fresh()->intake_type?->value)->toBe('GL')
        ->and($intake->clientIsBeneficiary())->toBeTrue();
});
