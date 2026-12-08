<?php

namespace App\Services\Dashboard;

use App\Enums\IntakeSource;
use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use App\Models\Assistance;
use App\Models\Barangay;
use App\Models\Client;
use App\Models\Intake;
use App\Models\Municipality;
use App\Models\User;
use App\Services\Intakes\FundSourceTotals;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Read-only dashboard aggregates.
 *
 * Money figures follow FundSourceTotals: Approved and Released intakes, by the
 * Asia/Manila calendar time of approved_at. Draft, For review, and Returned
 * never count. There is no budget and no percent-used figure.
 *
 * Date buckets are CASE ranges on UTC instants. DATE_FORMAT / strftime would
 * group the stored UTC clock and drop approvals just after midnight in Manila,
 * and those functions are not the same on SQLite and MySQL 8.
 *
 * @phpstan-type Bucket array{key: string, start: CarbonInterface, end: CarbonInterface, month: string, year: int}
 */
class DashboardMetrics
{
    public function __construct(private FundSourceTotals $fundTotals) {}

    /**
     * @return array{period: string, range: string, year: int}
     */
    public function filters(Request $request): array
    {
        $period = $request->query('period');
        $range = $request->query('range');
        $year = $request->query('year');

        return [
            'period' => is_string($period) && in_array($period, ['month', 'year', 'all'], true) ? $period : 'month',
            'range' => is_string($range) && in_array($range, ['1d', '1w', '1m', '3m', '1y', 'all'], true) ? $range : '1y',
            'year' => $this->selectedYear(is_string($year) ? $year : null),
        ];
    }

    public function greetingName(User $user): string
    {
        $name = trim($user->name);

        if ($name === '') {
            return 'there';
        }

        $parts = preg_split('/\s+/', $name);

        if (! is_array($parts)) {
            return 'there';
        }

        return $parts[0];
    }

    public function greeting(): string
    {
        $hour = $this->now()->hour;

        if ($hour < 12) {
            return 'Good morning';
        }

        if ($hour < 18) {
            return 'Good afternoon';
        }

        return 'Good evening';
    }

    /**
     * @return array{
     *     key: string,
     *     label: string,
     *     phrase: string,
     *     options: list<array{value: string, label: string}>
     * }
     */
    public function period(string $key): array
    {
        $labels = [
            'month' => $this->window('month')['label'],
            'year' => $this->window('year')['label'],
            'all' => 'All time',
        ];
        $phrases = [
            'month' => 'this month',
            'year' => 'this year',
            'all' => 'so far',
        ];

        return [
            'key' => $key,
            'label' => $labels[$key] ?? $labels['month'],
            'phrase' => $phrases[$key] ?? $phrases['month'],
            'options' => [
                ['value' => 'month', 'label' => $labels['month']],
                ['value' => 'year', 'label' => $labels['year']],
                ['value' => 'all', 'label' => $labels['all']],
            ],
        ];
    }

    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     kind: string,
     *     value: string,
     *     previous: string|null,
     *     direction: string,
     *     good: bool,
     *     delta_ratio: float|null,
     *     comparison: string|null,
     *     waiting_over_three_days: int|null
     * }>
     */
    public function kpis(string $period): array
    {
        $window = $this->window($period);
        $current = $this->summarize($window['start'], $window['end']);
        $previous = $window['previousStart'] instanceof CarbonInterface
            ? $this->summarize($window['previousStart'], $window['previousEnd'])
            : null;
        $comparison = $window['comparison'];
        $awaiting = $this->awaitingReviewCount();

        return [
            $this->kpi(
                'total_amount',
                'Total assistance amount',
                'money',
                $current['amount'],
                $previous['amount'] ?? null,
                $comparison,
                null,
            ),
            $this->kpi(
                'intakes',
                'Intakes',
                'count',
                (string) $current['count'],
                $previous === null ? null : (string) $previous['count'],
                $comparison,
                null,
            ),
            $this->kpi(
                'average',
                'Avg. amount per intake',
                'money',
                $this->average($current['amount'], $current['count']),
                $previous === null ? null : $this->average($previous['amount'], $previous['count']),
                $comparison,
                null,
            ),
            $this->kpi(
                'awaiting',
                'Awaiting approval',
                'count',
                (string) $awaiting,
                null,
                null,
                $this->waitingOverThreeDays(),
            ),
        ];
    }

    /**
     * @return array{
     *     points: list<array{month: string, year: int, amount: string}>,
     *     total: string,
     *     previous_total: string,
     *     direction: string,
     *     delta_ratio: float|null,
     *     comparison_label: string
     * }
     */
    public function series(string $range): array
    {
        $buckets = $this->buckets($range);
        $comparison = $this->comparisonLabel($range);

        if ($buckets === []) {
            return [
                'points' => [],
                'total' => '0.00',
                'previous_total' => '0.00',
                'direction' => 'flat',
                'delta_ratio' => null,
                'comparison_label' => $comparison,
            ];
        }

        $amounts = $this->sumBuckets($buckets);
        $points = [];

        foreach ($buckets as $bucket) {
            $points[] = [
                'month' => $bucket['month'],
                'year' => $bucket['year'],
                'amount' => $amounts[$bucket['key']] ?? '0.00',
            ];
        }

        $first = $buckets[0];
        $last = $buckets[count($buckets) - 1];
        $current = $this->summarize($first['start'], $last['end']);
        $seconds = (int) round($first['start']->diffInSeconds($last['end']));
        $previous = $this->summarize($first['start']->subSeconds($seconds), $first['start']);
        $direction = $this->direction((float) $current['amount'], (float) $previous['amount']);

        return [
            'points' => $points,
            'total' => $current['amount'],
            'previous_total' => $previous['amount'],
            'direction' => $direction,
            'delta_ratio' => $this->ratio((float) $current['amount'], (float) $previous['amount']),
            'comparison_label' => $comparison,
        ];
    }

    /**
     * @return list<array{key: string, name: string, count: int, amount: string, share: float}>
     */
    public function byType(string $period): array
    {
        $window = $this->window($period);
        $query = $this->constrain($this->base(), $window['start'], $window['end']);
        $rows = $query
            ->selectRaw('intakes.intake_type as intake_type, COUNT(*) as intake_count, COALESCE(SUM(intakes.assistance_amount), 0) as amount')
            ->groupBy('intakes.intake_type')
            ->get();

        $indexed = [];

        foreach ($rows as $row) {
            $type = $this->value($row, 'intake_type');

            if (! is_string($type) || $type === '') {
                continue;
            }

            $indexed[$type] = [
                'count' => (int) $this->value($row, 'intake_count'),
                'amount' => $this->money($this->value($row, 'amount')),
            ];
        }

        $total = 0.0;

        foreach ($indexed as $row) {
            $total += (float) $row['amount'];
        }

        $items = [];

        foreach (IntakeType::cases() as $type) {
            $count = $indexed[$type->value]['count'] ?? 0;
            $amount = $indexed[$type->value]['amount'] ?? '0.00';
            $items[] = [
                'key' => $type->value,
                'name' => $type->label(),
                'count' => $count,
                'amount' => $amount,
                'share' => $this->share((float) $amount, $total),
            ];
        }

        return $items;
    }

    /**
     * @return list<array{id: string|null, name: string, count: int, amount: string, share: float}>
     */
    public function byMunicipality(string $period): array
    {
        $window = $this->window($period);
        $query = $this->constrain($this->base(), $window['start'], $window['end']);
        $rows = $query
            ->leftJoin('barangays', 'barangays.id', '=', 'intakes.barangay_id')
            ->leftJoin('municipalities', 'municipalities.id', '=', 'barangays.municipality_id')
            ->selectRaw('municipalities.id as municipality_id, municipalities.name as municipality_name, COUNT(*) as intake_count, COALESCE(SUM(intakes.assistance_amount), 0) as amount')
            ->groupBy('municipalities.id', 'municipalities.name')
            ->get();

        $totalCount = 0;
        $items = [];

        foreach ($rows as $row) {
            $count = (int) $this->value($row, 'intake_count');
            $totalCount += $count;
            $id = $this->value($row, 'municipality_id');
            $name = $this->value($row, 'municipality_name');
            $items[] = [
                'id' => is_string($id) && $id !== '' ? $id : null,
                'name' => is_string($name) && $name !== '' ? $name : 'No municipality',
                'count' => $count,
                'amount' => $this->money($this->value($row, 'amount')),
                'share' => 0.0,
            ];
        }

        foreach ($items as $index => $item) {
            $items[$index]['share'] = $this->share((float) $item['count'], (float) $totalCount);
        }

        usort($items, function (array $left, array $right): int {
            if ($left['count'] !== $right['count']) {
                return $right['count'] <=> $left['count'];
            }

            return strcasecmp($left['name'], $right['name']);
        });

        return $items;
    }

    /**
     * @return array{
     *     year: int,
     *     items: list<array{id: string, name: string, code: string, amount: string, share: float}>,
     *     total: string,
     *     caption: string
     * }
     */
    public function fundSources(int $year): array
    {
        $totals = $this->fundTotals->forYear($year);

        return [
            'year' => $totals['year'],
            'items' => $totals['items'],
            'total' => $totals['total'],
            'caption' => $this->fundCaption($year),
        ];
    }

    /**
     * @return list<int>
     */
    public function years(int $selected): array
    {
        $years = $this->fundTotals->availableYears();

        if (! in_array($selected, $years, true)) {
            $years[] = $selected;
            sort($years);
        }

        return $years;
    }

    /**
     * @return array{
     *     days: list<array{day: string, walk_in: int, referral: int}>,
     *     referral_share: float,
     *     previous_share: float,
     *     direction: string,
     *     share_delta: float
     * }
     */
    public function week(): array
    {
        $start = $this->now()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $end = $start->addWeek();
        $buckets = $this->dayBuckets($start, 7, 'dow');
        $counts = $this->countBucketsBySource($buckets);
        $days = [];

        foreach ($buckets as $bucket) {
            $row = $counts[$bucket['key']] ?? ['walk_in' => 0, 'referral' => 0];
            $days[] = [
                'day' => $bucket['month'],
                'walk_in' => $row['walk_in'],
                'referral' => $row['referral'],
            ];
        }

        $current = $this->sourceCounts($start, $end);
        $previous = $this->sourceCounts($start->subWeek(), $start);
        $share = $this->referralShare($current['walk_in'], $current['referral']);
        $previousShare = $this->referralShare($previous['walk_in'], $previous['referral']);

        return [
            'days' => $days,
            'referral_share' => $share,
            'previous_share' => $previousShare,
            'direction' => $this->direction($share, $previousShare, 0.0001),
            'share_delta' => round($share - $previousShare, 4),
        ];
    }

    /**
     * @return list<array{
     *     id: string,
     *     control_number: string|null,
     *     client_name: string,
     *     municipality: string|null,
     *     barangay: string|null,
     *     assistance: string|null,
     *     type: string|null,
     *     amount: string|null,
     *     status: string,
     *     encoded_at: string
     * }>
     */
    public function recentIntakes(): array
    {
        $rows = [];

        foreach (Intake::query()->with(['client', 'barangay.municipality', 'assistance'])->latest('created_at')->latest('id')->limit(6)->get() as $intake) {
            $rows[] = $this->recentRow($intake);
        }

        return $rows;
    }

    public function awaitingReviewCount(): int
    {
        return Intake::query()->where('status', IntakeStatus::ForReview)->count();
    }

    /**
     * @return array{key: string, label: string, kind: string, value: string, previous: string|null, direction: string, good: bool, delta_ratio: float|null, comparison: string|null, waiting_over_three_days: int|null}
     */
    private function kpi(
        string $key,
        string $label,
        string $kind,
        string $value,
        ?string $previous,
        ?string $comparison,
        ?int $waiting,
    ): array {
        $direction = 'flat';
        $ratio = null;

        if ($previous !== null && $key !== 'awaiting') {
            $direction = $this->direction((float) $value, (float) $previous, $kind === 'count' ? 0.5 : 0.005);
            $ratio = $this->ratio((float) $value, (float) $previous);
        }

        return [
            'key' => $key,
            'label' => $label,
            'kind' => $kind,
            'value' => $value,
            'previous' => $previous,
            'direction' => $direction,
            'good' => $direction !== 'down',
            'delta_ratio' => $ratio,
            'comparison' => $comparison,
            'waiting_over_three_days' => $waiting,
        ];
    }

    /**
     * Waiting time uses updated_at. Submit refreshes that column, and intakes
     * have no separate queued-at timestamp.
     */
    private function waitingOverThreeDays(): int
    {
        return Intake::query()
            ->where('status', IntakeStatus::ForReview)
            ->where('updated_at', '<', $this->stamp($this->now()->subDays(3)))
            ->count();
    }

    /**
     * @return array{start: CarbonInterface|null, end: CarbonInterface|null, previousStart: CarbonInterface|null, previousEnd: CarbonInterface|null, comparison: string|null, label: string}
     */
    private function window(string $period): array
    {
        $now = $this->now();

        if ($period === 'all') {
            return [
                'start' => null,
                'end' => null,
                'previousStart' => null,
                'previousEnd' => null,
                'comparison' => null,
                'label' => 'All time',
            ];
        }

        if ($period === 'year') {
            $start = $now->startOfYear();
            $end = $start->addYear();

            return [
                'start' => $start,
                'end' => $end,
                'previousStart' => $start->subYear(),
                'previousEnd' => $start,
                'comparison' => (string) $start->subYear()->year,
                'label' => $this->rangeLabel($start, $end),
            ];
        }

        $start = $now->startOfMonth();
        $end = $start->addMonth();
        $previousStart = $start->subMonth();

        return [
            'start' => $start,
            'end' => $end,
            'previousStart' => $previousStart,
            'previousEnd' => $start,
            'comparison' => $this->monthName($previousStart),
            'label' => $this->rangeLabel($start, $end),
        ];
    }

    /**
     * @return list<Bucket>
     */
    private function buckets(string $range): array
    {
        $now = $this->now();

        return match ($range) {
            '1d' => $this->hourBuckets($now->startOfDay(), 24),
            '1w' => $this->dayBuckets($now->startOfDay()->subDays(6), 7, 'dow'),
            '1m' => $this->dayBuckets($now->startOfDay()->subDays(29), 30, 'day'),
            '3m' => $this->weekBuckets($now->startOfWeek(Carbon::MONDAY)->startOfDay()->subWeeks(11), 12),
            'all' => $this->allBuckets(),
            default => $this->monthBuckets($now->startOfMonth()->subMonths(11), 12),
        };
    }

    /**
     * @return list<Bucket>
     */
    private function allBuckets(): array
    {
        $min = $this->base()->min('intakes.approved_at');

        if (! is_string($min) || $min === '') {
            return $this->monthBuckets($this->now()->startOfMonth()->subMonths(11), 12);
        }

        $start = Carbon::parse($min, 'UTC')->timezone($this->timezone())->startOfMonth();
        $end = $this->now()->startOfMonth();
        $months = (int) round($start->diffInMonths($end)) + 1;

        if ($months > 36) {
            return $this->yearBuckets($start->year, $end->year);
        }

        return $this->monthBuckets($start, max($months, 1));
    }

    /**
     * @return list<Bucket>
     */
    private function hourBuckets(CarbonInterface $start, int $hours): array
    {
        $cursor = $start->timezone($this->timezone())->startOfHour();
        $buckets = [];

        for ($index = 0; $index < $hours; $index++) {
            $end = $cursor->copy()->addHour();
            $buckets[] = $this->bucket($cursor->format('Y-m-d H'), $cursor, $end, $this->hourLabel($cursor), $cursor->year);
            $cursor = $end;
        }

        return $buckets;
    }

    /**
     * @return list<Bucket>
     */
    private function dayBuckets(CarbonInterface $start, int $days, string $label): array
    {
        $cursor = $start->timezone($this->timezone())->startOfDay();
        $buckets = [];

        for ($index = 0; $index < $days; $index++) {
            $end = $cursor->copy()->addDay();
            $text = $label === 'dow'
                ? $this->dowLabel($cursor)
                : (string) $cursor->day;
            $buckets[] = $this->bucket($cursor->format('Y-m-d'), $cursor, $end, $text, $cursor->year);
            $cursor = $end;
        }

        return $buckets;
    }

    /**
     * @return list<Bucket>
     */
    private function weekBuckets(CarbonInterface $start, int $weeks): array
    {
        $cursor = $start->timezone($this->timezone())->startOfDay();
        $buckets = [];

        for ($index = 0; $index < $weeks; $index++) {
            $end = $cursor->copy()->addWeek();
            $buckets[] = $this->bucket(
                $cursor->format('Y-m-d'),
                $cursor,
                $end,
                $this->monthName($cursor).' '.$cursor->day,
                $cursor->year,
            );
            $cursor = $end;
        }

        return $buckets;
    }

    /**
     * @return list<Bucket>
     */
    private function monthBuckets(CarbonInterface $start, int $months): array
    {
        $cursor = $start->timezone($this->timezone())->startOfMonth();
        $buckets = [];

        for ($index = 0; $index < $months; $index++) {
            $end = $cursor->copy()->addMonth();
            $buckets[] = $this->bucket($cursor->format('Y-m'), $cursor, $end, $this->monthName($cursor), $cursor->year);
            $cursor = $end;
        }

        return $buckets;
    }

    /**
     * @return list<Bucket>
     */
    private function yearBuckets(int $from, int $to): array
    {
        $buckets = [];

        for ($year = $from; $year <= $to; $year++) {
            $cursor = Carbon::parse(sprintf('%d-01-01', $year), $this->timezone())->startOfDay();
            $buckets[] = $this->bucket((string) $year, $cursor, $cursor->copy()->addYear(), (string) $year, $year);
        }

        return $buckets;
    }

    /**
     * @return Bucket
     */
    private function bucket(string $key, CarbonInterface $start, CarbonInterface $end, string $month, int $year): array
    {
        return [
            'key' => $key,
            'start' => $start->copy(),
            'end' => $end->copy(),
            'month' => $month,
            'year' => $year,
        ];
    }

    /**
     * @param  list<Bucket>  $buckets
     * @return array<string, string>
     */
    private function sumBuckets(array $buckets): array
    {
        if ($buckets === []) {
            return [];
        }

        $case = $this->caseExpression($buckets);
        $bindings = $this->caseBindings($buckets);
        $last = $buckets[count($buckets) - 1];
        // Group by the alias: MySQL's ONLY_FULL_GROUP_BY cannot match a repeated CASE whose dates are separate placeholders.
        $rows = $this->constrain($this->base(), $buckets[0]['start'], $last['end'])
            ->selectRaw($case.' as bucket, SUM(intakes.assistance_amount) as amount', $bindings)
            ->groupBy('bucket')
            ->get();

        $amounts = [];

        foreach ($rows as $row) {
            $bucket = $this->value($row, 'bucket');

            if (! is_string($bucket) || $bucket === '') {
                continue;
            }

            $amounts[$bucket] = $this->money($this->value($row, 'amount'));
        }

        return $amounts;
    }

    /**
     * @param  list<Bucket>  $buckets
     * @return array<string, array{walk_in: int, referral: int}>
     */
    private function countBucketsBySource(array $buckets): array
    {
        if ($buckets === []) {
            return [];
        }

        $case = $this->caseExpression($buckets);
        $bindings = $this->caseBindings($buckets);
        $last = $buckets[count($buckets) - 1];
        $rows = $this->constrain($this->base(), $buckets[0]['start'], $last['end'])
            ->selectRaw($case.' as bucket, intakes.intake_source as source, COUNT(*) as intake_count', $bindings)
            ->groupBy('bucket', 'intakes.intake_source')
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $bucket = $this->value($row, 'bucket');

            if (! is_string($bucket) || $bucket === '') {
                continue;
            }

            $counts[$bucket] ??= ['walk_in' => 0, 'referral' => 0];
            $count = (int) $this->value($row, 'intake_count');
            $source = $this->value($row, 'source');

            if ($source === IntakeSource::WalkIn->value) {
                $counts[$bucket]['walk_in'] += $count;
            } elseif ($source === IntakeSource::Referral->value) {
                $counts[$bucket]['referral'] += $count;
            }
        }

        return $counts;
    }

    /**
     * @param  list<Bucket>  $buckets
     */
    /**
     * Placeholders only. Values are bound, so the SQL stays a literal string.
     *
     * @param  list<Bucket>  $buckets
     * @return literal-string
     */
    private function caseExpression(array $buckets): string
    {
        $sql = 'CASE';
        $count = count($buckets);

        for ($index = 0; $index < $count; $index++) {
            $sql .= ' WHEN intakes.approved_at >= ? AND intakes.approved_at < ? THEN ?';
        }

        return $sql.' ELSE NULL END';
    }

    /**
     * @param  list<Bucket>  $buckets
     * @return list<string>
     */
    private function caseBindings(array $buckets): array
    {
        $bindings = [];

        foreach ($buckets as $bucket) {
            $bindings[] = $this->stamp($bucket['start']);
            $bindings[] = $this->stamp($bucket['end']);
            $bindings[] = $bucket['key'];
        }

        return $bindings;
    }

    /**
     * @return array{count: int, amount: string}
     */
    private function summarize(?CarbonInterface $start, ?CarbonInterface $end): array
    {
        $row = $this->constrain($this->base(), $start, $end)
            ->selectRaw('COUNT(*) as intake_count, COALESCE(SUM(intakes.assistance_amount), 0) as amount')
            ->first();

        return [
            'count' => (int) $this->value($row, 'intake_count'),
            'amount' => $this->money($this->value($row, 'amount')),
        ];
    }

    /**
     * @return array{walk_in: int, referral: int}
     */
    private function sourceCounts(?CarbonInterface $start, ?CarbonInterface $end): array
    {
        $rows = $this->constrain($this->base(), $start, $end)
            ->selectRaw('intakes.intake_source as source, COUNT(*) as intake_count')
            ->groupBy('intakes.intake_source')
            ->get();
        $walk = 0;
        $referral = 0;

        foreach ($rows as $row) {
            $count = (int) $this->value($row, 'intake_count');
            $source = $this->value($row, 'source');

            if ($source === IntakeSource::WalkIn->value) {
                $walk = $count;
            } elseif ($source === IntakeSource::Referral->value) {
                $referral = $count;
            }
        }

        return ['walk_in' => $walk, 'referral' => $referral];
    }

    private function base(): Builder
    {
        return DB::table('intakes')
            ->whereNull('intakes.deleted_at')
            ->whereIn('intakes.status', $this->countedStatuses())
            ->whereNotNull('intakes.approved_at');
    }

    private function constrain(Builder $query, ?CarbonInterface $start, ?CarbonInterface $end): Builder
    {
        if ($start instanceof CarbonInterface) {
            $query->where('intakes.approved_at', '>=', $this->stamp($start));
        }

        if ($end instanceof CarbonInterface) {
            $query->where('intakes.approved_at', '<', $this->stamp($end));
        }

        return $query;
    }

    /**
     * @return list<string>
     */
    private function countedStatuses(): array
    {
        $configured = config('intakes.fund_total_statuses', [
            IntakeStatus::Approved->value,
            IntakeStatus::Released->value,
        ]);

        if (! is_array($configured)) {
            return [
                IntakeStatus::Approved->value,
                IntakeStatus::Released->value,
            ];
        }

        /** @var list<string> $statuses */
        $statuses = array_values(array_filter(
            $configured,
            fn (mixed $status): bool => is_string($status) && $status !== '',
        ));

        return $statuses;
    }

    /**
     * @return array{
     *     id: string,
     *     control_number: string|null,
     *     client_name: string,
     *     municipality: string|null,
     *     barangay: string|null,
     *     assistance: string|null,
     *     type: string|null,
     *     amount: string|null,
     *     status: string,
     *     encoded_at: string
     * }
     */
    private function recentRow(Intake $intake): array
    {
        $client = $intake->client;
        $barangay = $intake->barangay;
        $municipality = $barangay instanceof Barangay ? $barangay->municipality : null;
        $assistance = $intake->assistance;
        $created = $intake->created_at;

        return [
            'id' => $intake->id,
            'control_number' => $intake->control_number,
            'client_name' => $client instanceof Client
                ? $this->personName($client->first_name, $client->middle_name, $client->last_name, $client->suffix)
                : 'Unknown',
            'municipality' => $municipality instanceof Municipality ? $municipality->name : null,
            'barangay' => $barangay instanceof Barangay ? $barangay->name : null,
            'assistance' => $assistance instanceof Assistance ? $assistance->name : null,
            'type' => $intake->intake_type?->label(),
            'amount' => $intake->assistance_amount,
            'status' => $intake->status->label(),
            'encoded_at' => $created instanceof CarbonInterface
                ? $created->timezone($this->timezone())->format('M j, g:i A')
                : '',
        ];
    }

    private function personName(string $first, ?string $middle, string $last, ?string $suffix): string
    {
        $middleInitial = is_string($middle) && $middle !== ''
            ? ' '.mb_substr($middle, 0, 1).'.'
            : '';
        $suffixText = is_string($suffix) && $suffix !== '' ? ' '.$suffix : '';

        return trim($first.$middleInitial.' '.$last.$suffixText);
    }

    private function fundCaption(int $year): string
    {
        $now = $this->now();

        if ($year === $now->year) {
            return 'Approved and released intakes, Jan 1 – '.$this->monthName($now).' '.$now->day.', '.$year;
        }

        return 'Approved and released intakes, Jan 1 – Dec 31, '.$year;
    }

    private function rangeLabel(CarbonInterface $start, CarbonInterface $end): string
    {
        $last = $end->subDay();

        if ($start->year === $last->year && $start->month === $last->month) {
            return $this->monthName($start).' '.$start->day.' – '.$last->day.', '.$last->year;
        }

        if ($start->year === $last->year) {
            return $this->monthName($start).' '.$start->day.' – '.$this->monthName($last).' '.$last->day.', '.$last->year;
        }

        return $this->monthName($start).' '.$start->day.', '.$start->year.' – '.$this->monthName($last).' '.$last->day.', '.$last->year;
    }

    private function selectedYear(?string $year): int
    {
        $current = $this->now()->year;

        if ($year === null || preg_match('/^\d{4}$/', $year) !== 1) {
            return $current;
        }

        $candidate = (int) $year;

        if ($candidate < 2000 || $candidate > $current + 1) {
            return $current;
        }

        return $candidate;
    }

    private function comparisonLabel(string $range): string
    {
        return match ($range) {
            '1d' => 'prior day',
            '1w' => 'prior 7 days',
            '1m' => 'prior 30 days',
            '3m' => 'prior 12 weeks',
            'all' => 'prior period',
            default => 'prior 12 months',
        };
    }

    private function referralShare(int $walkIn, int $referral): float
    {
        $total = $walkIn + $referral;

        if ($total === 0) {
            return 0.0;
        }

        return round($referral / $total, 4);
    }

    private function direction(float $current, float $previous, float $epsilon = 0.005): string
    {
        if (abs($current - $previous) < $epsilon) {
            return 'flat';
        }

        return $current > $previous ? 'up' : 'down';
    }

    private function ratio(float $current, float $previous): ?float
    {
        if (abs($previous) < 0.00001) {
            return null;
        }

        return round(($current - $previous) / $previous, 4);
    }

    private function share(float $part, float $whole): float
    {
        if (abs($whole) < 0.00001) {
            return 0.0;
        }

        return round($part / $whole, 4);
    }

    private function average(string $amount, int $count): string
    {
        if ($count === 0) {
            return '0.00';
        }

        return $this->money((float) $amount / $count);
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function stamp(CarbonInterface $moment): string
    {
        return $moment->utc()->format('Y-m-d H:i:s');
    }

    private function value(?object $row, string $key): mixed
    {
        if (! is_object($row)) {
            return null;
        }

        $vars = get_object_vars($row);

        return array_key_exists($key, $vars) ? $vars[$key] : null;
    }

    private function now(): CarbonInterface
    {
        return now()->timezone($this->timezone());
    }

    private function timezone(): string
    {
        return (string) config('intakes.timezone', 'Asia/Manila');
    }

    private function monthName(CarbonInterface $date): string
    {
        return ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][$date->month - 1];
    }

    private function dowLabel(CarbonInterface $date): string
    {
        return ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][$date->dayOfWeekIso - 1];
    }

    private function hourLabel(CarbonInterface $date): string
    {
        $hour = $date->hour;
        $display = $hour % 12 === 0 ? 12 : $hour % 12;

        return $display.($hour < 12 ? ' AM' : ' PM');
    }
}
