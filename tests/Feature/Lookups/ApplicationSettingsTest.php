<?php

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingSeeder;

test('application settings update existing keys and refuse new ones', function () {
    $this->seed(SettingSeeder::class);
    $manager = userWithPermissions(['settings.manage']);
    $viewer = userWithPermissions(['fund_sources.view']);

    $this->actingAs($viewer)
        ->get(route('settings.show'))
        ->assertForbidden();

    $this->actingAs($manager)
        ->get(route('settings.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/settings')
            ->has('settings', 3)
            ->where('settings.0.key', 'governor')
            ->where('settings.1.key', 'pswd_officer')
            ->where('settings.2.key', 'disbursing_officer')
        );

    $this->actingAs($manager)
        ->put(route('settings.update'), [
            'settings' => [
                'governor' => 'Sample Governor',
                'pswd_officer' => '',
            ],
        ])
        ->assertRedirect(route('settings.show'));

    expect(Setting::query()->where('key', 'governor')->value('value'))->toBe('Sample Governor')
        ->and(Setting::query()->count())->toBe(3)
        ->and(Setting::query()->where('key', 'pswd_officer')->value('value'))->toBe('')
        ->and(Setting::query()->where('key', 'disbursing_officer')->value('value'))->toBe('');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'setting.updated',
        'actor_id' => $manager->id,
        'subject_type' => (new Setting)->getMorphClass(),
    ]);

    expect(Setting::query()->count())->toBe(3);

    $this->actingAs($manager)
        ->from(route('settings.show'))
        ->put(route('settings.update'), [
            'settings' => [
                'governor' => 'Someone Else',
                'vice_governor' => 'Not a key',
            ],
        ])
        ->assertSessionHasErrors('settings.vice_governor');

    expect(Setting::query()->where('key', 'governor')->value('value'))->toBe('Sample Governor')
        ->and(Setting::query()->where('key', 'vice_governor')->exists())->toBeFalse();
});

test('saving an unchanged setting does not write an audit row', function () {
    $this->seed(SettingSeeder::class);
    $manager = userWithPermissions(['settings.manage']);

    $this->actingAs($manager)
        ->put(route('settings.update'), [
            'settings' => [
                'governor' => '',
            ],
        ])
        ->assertRedirect(route('settings.show'));

    $this->assertDatabaseMissing('audit_logs', [
        'action' => 'setting.updated',
    ]);
});

test('the account settings redirect is not the application settings page', function () {
    $manager = userWithPermissions(['settings.manage']);

    $this->actingAs($manager)
        ->get('/settings')
        ->assertRedirect('/settings/profile');
});

test('a guest cannot open application settings', function () {
    $this->get(route('settings.show'))->assertRedirect('/login');
});

test('a user with no permissions cannot open application settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.show'))
        ->assertForbidden();
});
