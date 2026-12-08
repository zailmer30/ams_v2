<?php

use App\Authorization\PermissionCatalog;
use App\Enums\IntakeSource;
use App\Enums\IntakeType;
use App\Models\Assistance;
use App\Models\Barangay;
use App\Models\Client;
use App\Models\FundSource;
use App\Models\Intake;
use App\Models\Municipality;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users with dashboard view can visit the dashboard', function () {
    PermissionCatalog::sync();

    $user = User::factory()->create();
    $role = new Role;
    $role->name = 'Dashboard viewer';
    $role->guard_name = 'web';
    $role->key = 'dashboard-viewer';
    $role->is_system = false;
    $role->save();
    $role->givePermissionTo(Permission::findByName('dashboard.view', 'web'));
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});

test('authenticated users without dashboard view are forbidden', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page
            ->component('errors/403')
            ->where('permission', 'dashboard.view'));
});

test('dashboard metrics count approved and released intakes in manila time', function () {
    $this->travelTo(Carbon::parse('2026-06-15 08:00:00', 'Asia/Manila'));

    $user = userWithPermissions(['dashboard.view']);
    $user->forceFill(['name' => 'Maria Santos'])->save();

    $alpha = FundSource::factory()->create(['title' => 'Alpha Fund', 'code' => 'A-1', 'is_active' => true]);
    $bravo = FundSource::factory()->create(['title' => 'Bravo Fund', 'code' => 'B-1', 'is_active' => true]);
    $charlie = FundSource::factory()->create(['title' => 'Charlie Fund', 'code' => 'C-1', 'is_active' => true]);
    $digos = Municipality::factory()->create(['name' => 'Digos City']);
    $mattil = Barangay::factory()->create(['municipality_id' => $digos->id, 'name' => 'Mattil']);
    $medical = Assistance::factory()->create(['name' => 'Medical']);
    $client = Client::factory()->create([
        'first_name' => 'Rosalinda',
        'middle_name' => null,
        'last_name' => 'Dela Cruz',
        'suffix' => null,
        'barangay_id' => $mattil->id,
    ]);
    $draftClient = Client::factory()->create([
        'first_name' => 'Rosa',
        'middle_name' => null,
        'last_name' => 'Draft',
        'suffix' => null,
        'barangay_id' => $mattil->id,
    ]);

    $at = fn (string $moment): Carbon => Carbon::parse($moment, 'Asia/Manila')->utc();

    Intake::factory()->approved()->create([
        'fund_source_id' => $charlie->id,
        'assistance_amount' => '10.00',
        'approved_at' => $at('2025-12-31 23:30:00'),
        'created_at' => $at('2025-12-31 23:30:00'),
        'intake_type' => IntakeType::GuaranteeLetter,
        'intake_source' => IntakeSource::WalkIn,
    ]);
    Intake::factory()->approved()->create([
        'fund_source_id' => $alpha->id,
        'assistance_amount' => '25.00',
        'approved_at' => $at('2026-01-01 00:30:00'),
        'created_at' => $at('2026-01-01 00:30:00'),
        'intake_type' => IntakeType::GuaranteeLetter,
        'intake_source' => IntakeSource::WalkIn,
    ]);
    Intake::factory()->approved()->create([
        'fund_source_id' => $bravo->id,
        'assistance_amount' => '40.00',
        'approved_at' => $at('2026-05-20 09:00:00'),
        'created_at' => $at('2026-05-20 09:00:00'),
        'intake_type' => IntakeType::Cheque,
        'intake_source' => IntakeSource::WalkIn,
    ]);
    $deleted = Intake::factory()->approved()->create([
        'fund_source_id' => $alpha->id,
        'assistance_amount' => '80.00',
        'approved_at' => $at('2026-06-15 06:00:00'),
        'created_at' => $at('2026-06-15 06:00:00'),
        'client_id' => Client::factory()->create([
            'first_name' => 'Ghost',
            'middle_name' => null,
            'last_name' => 'Deleted',
            'suffix' => null,
        ]),
    ]);
    $deleted->delete();
    Intake::factory()->returned()->create([
        'fund_source_id' => $alpha->id,
        'assistance_amount' => '999.00',
        'approved_at' => $at('2026-06-11 08:00:00'),
        'created_at' => $at('2026-06-15 07:20:00'),
    ]);
    $stale = Intake::factory()->forReview()->create([
        'fund_source_id' => $alpha->id,
        'assistance_amount' => '999.00',
        'approved_at' => $at('2026-06-10 08:00:00'),
        'created_at' => $at('2026-06-15 07:30:00'),
    ]);
    $stale->timestamps = false;
    $stale->updated_at = $at('2026-06-10 08:00:00');
    $stale->save();
    Intake::factory()->forReview()->create([
        'fund_source_id' => $alpha->id,
        'assistance_amount' => '999.00',
        'approved_at' => $at('2026-06-14 08:00:00'),
        'created_at' => $at('2026-06-15 07:40:00'),
    ]);
    Intake::factory()->released()->create([
        'fund_source_id' => $alpha->id,
        'barangay_id' => $mattil->id,
        'assistance_amount' => '50.00',
        'approved_at' => $at('2026-06-16 09:00:00'),
        'created_at' => $at('2026-06-15 07:50:00'),
        'intake_type' => IntakeType::CashAdvance,
        'intake_source' => IntakeSource::Referral,
    ]);
    $walkIn = Intake::factory()->approved()->create([
        'fund_source_id' => $alpha->id,
        'barangay_id' => $mattil->id,
        'client_id' => $client->id,
        'assistance_id' => $medical->id,
        'assistance_amount' => '100.00',
        'approved_at' => $at('2026-06-15 07:00:00'),
        'created_at' => $at('2026-06-15 08:00:00'),
        'intake_type' => IntakeType::GuaranteeLetter,
        'intake_source' => IntakeSource::WalkIn,
    ]);
    Intake::factory()->draft()->create([
        'fund_source_id' => $alpha->id,
        'client_id' => $draftClient->id,
        'barangay_id' => $mattil->id,
        'assistance_amount' => '999.00',
        'approved_at' => $at('2026-06-15 07:30:00'),
        'created_at' => $at('2026-06-15 08:01:00'),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('greeting', 'Good morning')
            ->where('greetingName', 'Maria')
            ->where('canExport', false)
            ->where('awaitingReviewCount', 2)
            ->where('filters.period', 'month')
            ->where('filters.range', '1y')
            ->where('filters.year', 2026)
            ->where('period.label', 'Jun 1 – 30, 2026')
            ->where('period.phrase', 'this month')
            ->missing('budget')
            ->missing('percent_used')
            ->missing('percentUsed')
            ->where('kpis', function ($kpis) {
                $byKey = collect($kpis)->keyBy('key');

                expect($byKey['total_amount']['value'])->toBe('150.00')
                    ->and($byKey['total_amount']['previous'])->toBe('40.00')
                    ->and($byKey['total_amount']['direction'])->toBe('up')
                    ->and($byKey['total_amount']['delta_ratio'])->toEqual(2.75)
                    ->and($byKey['total_amount']['comparison'])->toBe('May')
                    ->and($byKey['intakes']['value'])->toBe('2')
                    ->and($byKey['intakes']['previous'])->toBe('1')
                    ->and($byKey['average']['value'])->toBe('75.00')
                    ->and($byKey['average']['previous'])->toBe('40.00')
                    ->and($byKey['awaiting']['value'])->toBe('2')
                    ->and($byKey['awaiting']['waiting_over_three_days'])->toBe(1)
                    ->and($byKey->has('budget'))->toBeFalse();

                return true;
            })
            ->where('byType', function ($types) {
                $byKey = collect($types)->keyBy('key');

                expect($byKey['GL']['amount'])->toBe('100.00')
                    ->and($byKey['GL']['count'])->toBe(1)
                    ->and($byKey['CA']['amount'])->toBe('50.00')
                    ->and($byKey['CA']['count'])->toBe(1)
                    ->and($byKey['Cheque']['amount'])->toBe('0.00')
                    ->and($byKey['Cheque']['count'])->toBe(0);

                return true;
            })
            ->where('byMunicipality', function ($rows) use ($digos) {
                expect($rows)->toHaveCount(1)
                    ->and($rows[0]['id'])->toBe($digos->id)
                    ->and($rows[0]['name'])->toBe('Digos City')
                    ->and($rows[0]['count'])->toBe(2)
                    ->and($rows[0]['amount'])->toBe('150.00');

                return true;
            })
            ->where('fundSources', function ($fund) {
                $items = collect($fund['items'])->keyBy('name');

                expect($fund['year'])->toBe(2026)
                    ->and($fund['total'])->toBe('215.00')
                    ->and($fund['caption'])->toBe('Approved and released intakes, Jan 1 – Jun 15, 2026')
                    ->and($fund)->not->toHaveKey('budget')
                    ->and($items['Alpha Fund']['amount'])->toBe('175.00')
                    ->and($items['Bravo Fund']['amount'])->toBe('40.00')
                    ->and($items['Charlie Fund']['amount'])->toBe('0.00');

                foreach ($fund['items'] as $item) {
                    expect($item)->not->toHaveKeys(['budget', 'percent_used', 'percentUsed']);
                }

                return true;
            })
            ->where('approvedSeries', function ($points) {
                expect($points)->toHaveCount(12)
                    ->and(seriesAmount($points, 'Dec', 2025))->toBe('10.00')
                    ->and(seriesAmount($points, 'Jan', 2026))->toBe('25.00')
                    ->and(seriesAmount($points, 'May', 2026))->toBe('40.00')
                    ->and(seriesAmount($points, 'Jun', 2026))->toBe('150.00')
                    ->and(seriesAmount($points, 'Jul', 2025))->toBe('0.00');

                return true;
            })
            ->where('series.total', '225.00')
            ->where('series.previous_total', '0.00')
            ->where('series.direction', 'up')
            ->where('series.delta_ratio', null)
            ->where('series.comparison_label', 'prior 12 months')
            ->where('weekBySource', function ($days) {
                $byDay = collect($days)->keyBy('day');

                expect($byDay)->toHaveCount(7)
                    ->and($byDay['Mon']['walk_in'])->toBe(1)
                    ->and($byDay['Mon']['referral'])->toBe(0)
                    ->and($byDay['Tue']['walk_in'])->toBe(0)
                    ->and($byDay['Tue']['referral'])->toBe(1)
                    ->and($byDay['Wed']['walk_in'])->toBe(0)
                    ->and($byDay['Wed']['referral'])->toBe(0);

                return true;
            })
            ->where('week.referral_share', 0.5)
            ->where('week.direction', 'up')
            ->where('recentIntakes', function ($rows) use ($walkIn) {
                expect($rows)->toHaveCount(6)
                    ->and($rows[0]['client_name'])->toBe('Rosa Draft')
                    ->and($rows[0]['status'])->toBe('Draft')
                    ->and($rows[0]['amount'])->toBe('999.00')
                    ->and($rows[0]['control_number'])->toBeNull()
                    ->and($rows[1]['id'])->toBe($walkIn->id)
                    ->and($rows[1]['client_name'])->toBe('Rosalinda Dela Cruz')
                    ->and($rows[1]['status'])->toBe('Approved')
                    ->and($rows[1]['municipality'])->toBe('Digos City')
                    ->and($rows[1]['barangay'])->toBe('Mattil')
                    ->and($rows[1]['assistance'])->toBe('Medical')
                    ->and($rows[1]['type'])->toBe('Guarantee Letter')
                    ->and($rows[1]['amount'])->toBe('100.00')
                    ->and(collect($rows)->pluck('client_name')->all())->not->toContain('Ghost Deleted');

                return true;
            }));
});

test('the fund source year picker follows the manila approval year', function () {
    $this->travelTo(Carbon::parse('2026-06-15 08:00:00', 'Asia/Manila'));

    $user = userWithPermissions(['dashboard.view']);
    $source = FundSource::factory()->create(['title' => 'Alpha Fund', 'code' => 'A-1', 'is_active' => true]);

    Intake::factory()->approved()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '25.00',
        'approved_at' => Carbon::parse('2026-01-01 00:30:00', 'Asia/Manila')->utc(),
    ]);
    Intake::factory()->released()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '10.00',
        'approved_at' => Carbon::parse('2025-12-31 23:30:00', 'Asia/Manila')->utc(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard', ['year' => 2025]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters.year', 2025)
            ->where('fundSources.year', 2025)
            ->where('fundSources.total', '10.00')
            ->where('fundSources.caption', 'Approved and released intakes, Jan 1 – Dec 31, 2025'));

    $this->actingAs($user)
        ->get(route('dashboard', ['year' => 1999]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters.year', 2026)
            ->where('fundSources.total', '25.00'));

    $this->actingAs($user)
        ->get(route('dashboard', ['period' => 'year']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters.period', 'year')
            ->where('kpis', function ($kpis) {
                $total = collect($kpis)->firstWhere('key', 'total_amount');

                expect($total['value'])->toBe('25.00');

                return true;
            }));

    $this->actingAs($user)
        ->get(route('dashboard', ['period' => 'all']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('kpis', function ($kpis) {
                $total = collect($kpis)->firstWhere('key', 'total_amount');

                expect($total['value'])->toBe('35.00')
                    ->and($total['previous'])->toBeNull();

                return true;
            }));

    $this->actingAs($user)
        ->get(route('dashboard', ['period' => 'nope', 'range' => 'nope']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('filters.period', 'month')
            ->where('filters.range', '1y'));
});

test('an empty dashboard returns zero totals and no budget fields', function () {
    $this->travelTo(Carbon::parse('2026-06-15 08:00:00', 'Asia/Manila'));

    $user = userWithPermissions(['dashboard.view']);
    $user->forceFill(['name' => 'Maria Santos'])->save();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('greeting', 'Good morning')
            ->where('greetingName', 'Maria')
            ->where('canExport', false)
            ->where('awaitingReviewCount', 0)
            ->where('recentIntakes', [])
            ->where('byMunicipality', [])
            ->where('fundSources.total', '0.00')
            ->where('fundSources.caption', 'Approved and released intakes, Jan 1 – Jun 15, 2026')
            ->where('years', [2026])
            ->missing('budget')
            ->missing('percent_used')
            ->where('kpis', function ($kpis) {
                $byKey = collect($kpis)->keyBy('key');

                expect($byKey['total_amount']['value'])->toBe('0.00')
                    ->and($byKey['total_amount']['direction'])->toBe('flat')
                    ->and($byKey['intakes']['value'])->toBe('0')
                    ->and($byKey['average']['value'])->toBe('0.00')
                    ->and($byKey['awaiting']['value'])->toBe('0')
                    ->and($byKey['awaiting']['waiting_over_three_days'])->toBe(0);

                return true;
            })
            ->where('byType', function ($types) {
                expect($types)->toHaveCount(3);

                foreach ($types as $type) {
                    expect($type['amount'])->toBe('0.00')
                        ->and($type['count'])->toBe(0);
                }

                return true;
            })
            ->where('approvedSeries', function ($points) {
                expect($points)->toHaveCount(12);

                foreach ($points as $point) {
                    expect($point['amount'])->toBe('0.00');
                }

                return true;
            })
            ->where('weekBySource', function ($days) {
                expect($days)->toHaveCount(7);

                foreach ($days as $day) {
                    expect($day['walk_in'])->toBe(0)
                        ->and($day['referral'])->toBe(0);
                }

                return true;
            })
            ->where('week.referral_share', 0)
            ->where('week.direction', 'flat'));
});

test('dashboard series ranges use manila buckets', function () {
    $this->travelTo(Carbon::parse('2026-06-15 08:00:00', 'Asia/Manila'));

    $user = userWithPermissions(['dashboard.view']);

    Intake::factory()->approved()->create([
        'assistance_amount' => '25.00',
        'approved_at' => Carbon::parse('2026-01-01 00:30:00', 'Asia/Manila')->utc(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard', ['range' => '1d']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('approvedSeries', fn ($points) => count($points) === 24));

    $this->actingAs($user)
        ->get(route('dashboard', ['range' => '1w']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('approvedSeries', fn ($points) => count($points) === 7));

    $this->actingAs($user)
        ->get(route('dashboard', ['range' => '1m']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('approvedSeries', fn ($points) => count($points) === 30));

    $this->actingAs($user)
        ->get(route('dashboard', ['range' => '3m']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('approvedSeries', fn ($points) => count($points) === 12));

    $this->actingAs($user)
        ->get(route('dashboard', ['range' => 'all']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('approvedSeries', function ($points) {
            expect($points)->toHaveCount(6)
                ->and(seriesAmount($points, 'Jan', 2026))->toBe('25.00')
                ->and(seriesAmount($points, 'Jun', 2026))->toBe('0.00');

            return true;
        }));
});

test('the dashboard tells the page whether the user can export intakes', function () {
    $allowed = userWithPermissions(['dashboard.view', 'intakes.export']);

    $this->actingAs($allowed)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('canExport', true)
            ->where('auth.permissions', function ($permissions) {
                expect(collect($permissions)->all())->toContain('intakes.export');

                return true;
            }));

    $denied = userWithPermissions(['dashboard.view']);

    $this->actingAs($denied)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('canExport', false));
});

function seriesAmount(mixed $points, string $month, int $year): ?string
{
    foreach ($points as $point) {
        if ($point['month'] === $month && $point['year'] === $year) {
            return $point['amount'];
        }
    }

    return null;
}
