<?php

namespace App\Services\Intakes;

use App\Enums\IntakeStatus;
use App\Models\FundSource;
use App\Models\Intake;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Yearly accumulated totals per fund source. No budget table or percent-used.
 *
 * Dashboard prop shape (p3-dashboard):
 *   fundSources: { year, items: { name, amount, share }[], total }
 *
 * `share` is the item's fraction of the year total (0..1), not a budget used %.
 */
class FundSourceTotals
{
    /**
     * @return array{
     *     year: int,
     *     items: list<array{id: string, name: string, code: string, amount: string, share: float}>,
     *     total: string
     * }
     */
    public function forYear(int $year): array
    {
        [$start, $end] = $this->utcYearBounds($year);

        $counted = Intake::query()
            ->whereIn('status', $this->countedStatuses())
            ->whereNotNull('approved_at')
            ->whereNotNull('fund_source_id')
            ->where('approved_at', '>=', $start)
            ->where('approved_at', '<', $end);

        $sums = (clone $counted)
            ->select('fund_source_id', DB::raw('SUM(assistance_amount) as amount'))
            ->groupBy('fund_source_id')
            ->pluck('amount', 'fund_source_id');

        $total = $this->money($counted->sum('assistance_amount'));

        $countedIds = $sums->keys()->all();

        $sources = FundSource::query()
            ->where(function ($query) use ($countedIds): void {
                $query->where('is_active', true);

                if ($countedIds !== []) {
                    $query->orWhereIn('id', $countedIds);
                }
            })
            ->orderBy('title')
            ->orderBy('id')
            ->get();

        $items = [];

        foreach ($sources as $source) {
            $amount = $this->money($sums->get($source->id, 0));

            $items[] = [
                'id' => $source->id,
                'name' => $source->title,
                'code' => $source->code,
                'amount' => $amount,
                'share' => $this->share($amount, $total),
            ];
        }

        return [
            'year' => $year,
            'items' => $items,
            'total' => $total,
        ];
    }

    public function currentYear(): int
    {
        return (int) now()->timezone($this->timezone())->year;
    }

    /**
     * Manila calendar years that have counted intakes, plus the current year.
     *
     * @return list<int>
     */
    public function availableYears(): array
    {
        $timezone = $this->timezone();
        $years = Intake::query()
            ->whereIn('status', $this->countedStatuses())
            ->whereNotNull('approved_at')
            ->pluck('approved_at')
            ->map(fn (mixed $approvedAt): int => (int) Carbon::parse($approvedAt)->timezone($timezone)->year)
            ->all();

        $years[] = $this->currentYear();

        $unique = array_values(array_unique($years));
        sort($unique);

        return $unique;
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
     * UTC start (inclusive) and end (exclusive) of a Manila calendar year.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function utcYearBounds(int $year): array
    {
        $timezone = $this->timezone();

        return [
            Carbon::parse(sprintf('%d-01-01 00:00:00', $year), $timezone)->utc(),
            Carbon::parse(sprintf('%d-01-01 00:00:00', $year + 1), $timezone)->utc(),
        ];
    }

    private function timezone(): string
    {
        return (string) config('intakes.timezone', 'Asia/Manila');
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function share(string $amount, string $total): float
    {
        if ((float) $total === 0.0) {
            return 0.0;
        }

        return round((float) $amount / (float) $total, 4);
    }
}
