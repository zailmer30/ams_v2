<?php

use App\Enums\IntakeStatus;
use App\Models\FundSource;
use App\Models\Intake;
use App\Services\Intakes\FundSourceTotals;
use Illuminate\Support\Carbon;

function fundSourceTotals(): FundSourceTotals
{
    return app(FundSourceTotals::class);
}

/**
 * @param  list<array{id: string, name: string, code: string, amount: string, share: float}>  $items
 * @return array<string, array{id: string, name: string, code: string, amount: string, share: float}>
 */
function fundSourceItemsByName(array $items): array
{
    $keyed = [];

    foreach ($items as $item) {
        $keyed[$item['name']] = $item;
    }

    return $keyed;
}

it('matches a hand-computed yearly total across three fund sources', function () {
    $this->travelTo(Carbon::parse('2026-06-15 12:00:00', 'UTC'));

    $alpha = FundSource::factory()->create(['title' => 'Alpha Fund', 'code' => 'A-1', 'is_active' => true]);
    $bravo = FundSource::factory()->create(['title' => 'Bravo Fund', 'code' => 'B-1', 'is_active' => true]);
    $charlie = FundSource::factory()->create(['title' => 'Charlie Fund', 'code' => 'C-1', 'is_active' => true]);

    Intake::factory()->approved()->create([
        'fund_source_id' => $alpha->id,
        'assistance_amount' => '100.00',
        'approved_at' => Carbon::parse('2026-03-01 00:00:00', 'UTC'),
    ]);
    Intake::factory()->released()->create([
        'fund_source_id' => $alpha->id,
        'assistance_amount' => '50.00',
        'approved_at' => Carbon::parse('2026-04-01 00:00:00', 'UTC'),
    ]);
    Intake::factory()->approved()->create([
        'fund_source_id' => $bravo->id,
        'assistance_amount' => '90.00',
        'approved_at' => Carbon::parse('2026-05-01 00:00:00', 'UTC'),
    ]);
    Intake::factory()->released()->create([
        'fund_source_id' => $charlie->id,
        'assistance_amount' => '60.00',
        'approved_at' => Carbon::parse('2026-06-01 00:00:00', 'UTC'),
    ]);

    $totals = fundSourceTotals()->forYear(2026);
    $items = fundSourceItemsByName($totals['items']);

    expect($totals['year'])->toBe(2026)
        ->and($totals['total'])->toBe('300.00')
        ->and($totals['items'])->toHaveCount(3)
        ->and($items['Alpha Fund']['amount'])->toBe('150.00')
        ->and($items['Alpha Fund']['code'])->toBe('A-1')
        ->and($items['Alpha Fund']['share'])->toBe(0.5)
        ->and($items['Bravo Fund']['amount'])->toBe('90.00')
        ->and($items['Bravo Fund']['share'])->toBe(0.3)
        ->and($items['Charlie Fund']['amount'])->toBe('60.00')
        ->and($items['Charlie Fund']['share'])->toBe(0.2);
});

it('excludes draft, for review, and returned intakes from fund totals', function () {
    $this->travelTo(Carbon::parse('2026-06-15 12:00:00', 'UTC'));

    $source = FundSource::factory()->create(['title' => 'Counted', 'code' => 'CNT']);

    Intake::factory()->approved()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '10.00',
        'approved_at' => now(),
    ]);
    Intake::factory()->draft()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '999.00',
    ]);
    Intake::factory()->forReview()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '999.00',
    ]);
    Intake::factory()->returned()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '999.00',
    ]);

    $totals = fundSourceTotals()->forYear(2026);

    expect($totals['total'])->toBe('10.00')
        ->and($totals['items'][0]['amount'])->toBe('10.00');
});

it('excludes soft-deleted intakes from fund totals', function () {
    $this->travelTo(Carbon::parse('2026-06-15 12:00:00', 'UTC'));

    $source = FundSource::factory()->create(['title' => 'Live', 'code' => 'LIVE']);

    Intake::factory()->approved()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '25.00',
        'approved_at' => now(),
    ]);
    $deleted = Intake::factory()->approved()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '75.00',
        'approved_at' => now(),
    ]);
    $deleted->delete();

    $totals = fundSourceTotals()->forYear(2026);

    expect($totals['total'])->toBe('25.00');
});

it('keys the year off approved_at in Manila time, not created_at', function () {
    $this->travelTo(Carbon::parse('2026-06-15 12:00:00', 'UTC'));

    $source = FundSource::factory()->create(['title' => 'Year Bound', 'code' => 'YB']);

    Intake::factory()->approved()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '40.00',
        'created_at' => Carbon::parse('2025-06-01 00:00:00', 'UTC'),
        'approved_at' => Carbon::parse('2026-03-01 00:00:00', 'UTC'),
    ]);
    Intake::factory()->approved()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '5.00',
        'created_at' => Carbon::parse('2026-06-01 00:00:00', 'UTC'),
        'approved_at' => Carbon::parse('2025-11-01 00:00:00', 'UTC'),
    ]);

    $still2026 = Intake::factory()->approved()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '7.00',
        'created_at' => Carbon::parse('2026-12-31 00:00:00', 'UTC'),
        'approved_at' => Carbon::parse('2026-12-31 15:00:00', 'UTC'),
    ]);
    $manilaNewYear = Intake::factory()->approved()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '11.00',
        'created_at' => Carbon::parse('2026-12-31 00:00:00', 'UTC'),
        'approved_at' => Carbon::parse('2027-01-01 07:00:00', 'Asia/Manila')->utc(),
    ]);

    expect(config('app.timezone'))->toBe('UTC')
        ->and($still2026->fresh()?->approved_at?->toDateTimeString())->toBe('2026-12-31 15:00:00')
        ->and($manilaNewYear->fresh()?->approved_at?->toDateTimeString())->toBe('2026-12-31 23:00:00');

    expect(fundSourceTotals()->forYear(2025)['total'])->toBe('5.00')
        ->and(fundSourceTotals()->forYear(2026)['total'])->toBe('47.00')
        ->and(fundSourceTotals()->forYear(2027)['total'])->toBe('11.00');
});

it('honours a configured counted-status set', function () {
    $this->travelTo(Carbon::parse('2026-06-15 12:00:00', 'UTC'));

    config(['intakes.fund_total_statuses' => [IntakeStatus::Released->value]]);

    $source = FundSource::factory()->create(['title' => 'Released Only', 'code' => 'RO']);

    Intake::factory()->approved()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '80.00',
        'approved_at' => now(),
    ]);
    Intake::factory()->released()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '20.00',
        'approved_at' => now(),
    ]);

    expect(fundSourceTotals()->forYear(2026)['total'])->toBe('20.00');
});

it('keeps decimal sums exact as two-decimal strings', function () {
    $this->travelTo(Carbon::parse('2026-06-15 12:00:00', 'UTC'));

    $source = FundSource::factory()->create(['title' => 'Cents', 'code' => 'CTS']);

    Intake::factory()->approved()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '0.10',
        'approved_at' => now(),
    ]);
    Intake::factory()->released()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '0.20',
        'approved_at' => now(),
    ]);

    $totals = fundSourceTotals()->forYear(2026);

    expect($totals['total'])->toBe('0.30')
        ->and($totals['items'][0]['amount'])->toBe('0.30');
});

it('includes zero-amount active sources and inactive sources that have amounts', function () {
    $this->travelTo(Carbon::parse('2026-06-15 12:00:00', 'UTC'));

    $activeZero = FundSource::factory()->create(['title' => 'Active Zero', 'code' => 'AZ', 'is_active' => true]);
    $inactiveZero = FundSource::factory()->create(['title' => 'Inactive Zero', 'code' => 'IZ', 'is_active' => false]);
    $inactiveWithAmount = FundSource::factory()->create(['title' => 'Inactive Used', 'code' => 'IU', 'is_active' => false]);

    Intake::factory()->approved()->create([
        'fund_source_id' => $inactiveWithAmount->id,
        'assistance_amount' => '15.00',
        'approved_at' => now(),
    ]);

    $totals = fundSourceTotals()->forYear(2026);
    $names = array_column($totals['items'], 'name');

    expect($names)->toContain('Active Zero')
        ->and($names)->toContain('Inactive Used')
        ->and($names)->not->toContain('Inactive Zero')
        ->and(fundSourceItemsByName($totals['items'])['Active Zero']['amount'])->toBe('0.00')
        ->and(fundSourceItemsByName($totals['items'])['Active Zero']['share'])->toBe(0.0)
        ->and(fundSourceItemsByName($totals['items'])['Inactive Used']['amount'])->toBe('15.00')
        ->and($totals['total'])->toBe('15.00');

    expect($activeZero->is_active)->toBeTrue()
        ->and($inactiveZero->is_active)->toBeFalse();
});

it('lists years that have counted intakes plus the current Manila year', function () {
    Carbon::setTestNow(Carbon::parse('2027-01-01 07:00:00', 'Asia/Manila'));

    $source = FundSource::factory()->create();

    Intake::factory()->approved()->create([
        'fund_source_id' => $source->id,
        'assistance_amount' => '1.00',
        'approved_at' => Carbon::parse('2025-06-01 00:00:00', 'UTC'),
    ]);

    expect(config('app.timezone'))->toBe('UTC')
        ->and(now()->year)->toBe(2026)
        ->and(fundSourceTotals()->availableYears())->toBe([2025, 2027]);
});
