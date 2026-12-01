<?php

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class);

/**
 * @return list<string>
 */
function p2Tables(): array
{
    return [
        'municipalities',
        'barangays',
        'assistances',
        'payees',
        'fund_sources',
        'settings',
        'clients',
        'beneficiaries',
        'intakes',
        'family_members',
        'intake_status_histories',
        'control_number_sequences',
    ];
}

it('migrates the p2 schema up and rolls it back to the pre-p2 state', function () {
    $this->artisan('migrate:fresh')->assertSuccessful();

    foreach (p2Tables() as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }

    expect(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasTable('audit_logs'))->toBeTrue();

    $this->artisan('migrate:rollback', ['--step' => count(p2Tables())])->assertSuccessful();

    foreach (p2Tables() as $table) {
        expect(Schema::hasTable($table))->toBeFalse();
    }

    expect(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasTable('audit_logs'))->toBeTrue()
        ->and(Schema::hasTable('roles'))->toBeTrue();

    $this->artisan('migrate')->assertSuccessful();

    foreach (p2Tables() as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }
});
