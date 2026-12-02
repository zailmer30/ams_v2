<?php

use App\Models\Assistance;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\Setting;
use Database\Seeders\AssistanceSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MunicipalitySeeder;
use Database\Seeders\SettingSeeder;

it('seeds municipalities, assistances, and settings on a fresh database', function () {
    $this->seed([
        MunicipalitySeeder::class,
        AssistanceSeeder::class,
        SettingSeeder::class,
    ]);

    expect(Municipality::query()->count())->toBe(10)
        ->and(Barangay::query()->count())->toBe(232)
        ->and(Assistance::query()->count())->toBe(7)
        ->and(Setting::query()->pluck('key')->all())->toEqualCanonicalizing([
            'governor',
            'pswd_officer',
            'disbursing_officer',
            'budget_officer',
            'accountant',
            'treasurer',
        ]);

    expect(Municipality::query()->where('name', 'City of Digos')->exists())->toBeTrue()
        ->and(Municipality::query()->where('name', 'Davao City')->exists())->toBeFalse();

    $hospital = Assistance::query()->where('slug', 'hospital')->first();

    expect($hospital)->not->toBeNull()
        ->and($hospital->description)->toBe('hospital')
        ->and($hospital->problem_presented)->toContain('$gender')
        ->and($hospital->problem_presented)->toContain('$relationship')
        ->and($hospital->problem_presented)->toContain('$bill');

    expect(Assistance::query()->where('problem_presented', '!=', '')->count())->toBe(7);

    expect(Setting::query()->where('key', 'governor')->value('value'))->toBe('')
        ->and(Setting::query()->where('key', 'vice governor')->exists())->toBeFalse()
        ->and(Setting::query()->where('key', 'vice_governor')->exists())->toBeFalse();
});

it('is idempotent when the p2 seeders run twice', function () {
    $this->seed([
        MunicipalitySeeder::class,
        AssistanceSeeder::class,
        SettingSeeder::class,
    ]);

    Setting::query()->where('key', 'governor')->update(['value' => 'Placeholder Name']);

    $this->seed([
        MunicipalitySeeder::class,
        AssistanceSeeder::class,
        SettingSeeder::class,
    ]);

    expect(Municipality::query()->count())->toBe(10)
        ->and(Barangay::query()->count())->toBe(232)
        ->and(Assistance::query()->count())->toBe(7)
        ->and(Setting::query()->count())->toBe(6)
        ->and(Setting::query()->where('key', 'governor')->value('value'))->toBe('Placeholder Name');
});

it('runs with rbac seeding without replacing the super admin role', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Role::query()->where('name', config('permissions.super_admin_role'))->exists())->toBeTrue()
        ->and(Municipality::query()->count())->toBe(10)
        ->and(Barangay::query()->count())->toBe(232)
        ->and(Assistance::query()->count())->toBe(7)
        ->and(Setting::query()->count())->toBe(6);
});
