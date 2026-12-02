<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexFundSourcesRequest;
use App\Http\Requests\StoreFundSourceRequest;
use App\Http\Requests\UpdateFundSourceRequest;
use App\Models\FundSource;
use App\Services\Intakes\FundSourceTotals;
use App\Services\Lookups\LookupWriter;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FundSourceController extends Controller
{
    public function __construct(
        private LookupWriter $lookups,
        private FundSourceTotals $totals,
    ) {}

    public function index(IndexFundSourcesRequest $request): Response
    {
        $filters = $request->filters();
        $year = $this->year($request);
        $filters['year'] = $year;

        $fundSources = $request->lookupQuery()
            ->order(
                $request->lookupQuery()->constrain(
                    FundSource::query()->withCount([
                        'intakes as intakes_count' => function ($query): void {
                            $query->withTrashed();
                        },
                    ]),
                    $request->columns(),
                ),
                $request->sortColumns(),
                $request->defaultColumn(),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (FundSource $source): array => [
                'id' => $source->id,
                'title' => $source->title,
                'code' => $source->code,
                'is_active' => $source->is_active,
                'in_use' => (int) $source->getAttribute('intakes_count') > 0,
            ]);

        $years = $this->totals->availableYears();

        if (! in_array($year, $years, true)) {
            $years[] = $year;
            sort($years);
        }

        return Inertia::render('fund-sources/index', [
            'fundSources' => $fundSources,
            'filters' => $filters,
            'years' => $years,
            'totalsCaption' => 'Approved and released',
            'totals' => $this->totalsPayload($year),
        ]);
    }

    public function store(StoreFundSourceRequest $request): RedirectResponse
    {
        $this->lookups->create(new FundSource, 'fund_source.created', [
            'title' => $request->string('title')->toString(),
            'code' => $request->string('code')->toString(),
        ], ['title', 'code']);

        return $this->back('Fund source created.');
    }

    public function update(UpdateFundSourceRequest $request, FundSource $fundSource): RedirectResponse
    {
        $this->lookups->update($fundSource, 'fund_source.updated', [
            'title' => $request->string('title')->toString(),
            'code' => $request->string('code')->toString(),
        ], ['title', 'code']);

        return $this->back('Fund source saved.');
    }

    public function deactivate(FundSource $fundSource): RedirectResponse
    {
        $this->authorize('delete', $fundSource);

        $result = $this->lookups->deactivate(
            $fundSource,
            'fund_source.deactivated',
            $fundSource->isInUse(),
            ['title', 'code'],
        );

        return $this->back($this->retired('Fund source', $result));
    }

    public function reactivate(FundSource $fundSource): RedirectResponse
    {
        $this->authorize('update', $fundSource);

        $this->lookups->reactivate($fundSource, 'fund_source.reactivated', ['title', 'code']);

        return $this->back('Fund source reactivated.');
    }

    private function year(IndexFundSourcesRequest $request): int
    {
        $current = $this->totals->currentYear();
        $requested = (int) $request->query('year', 0);

        if ($requested < 2000 || $requested > $current + 1) {
            return $current;
        }

        return $requested;
    }

    /**
     * Read-only yearly totals. `share` from the service is a fraction of the
     * year total, not a budget, and is not sent to this screen.
     *
     * @return array{year: int, items: list<array{id: string, name: string, code: string, amount: string}>, total: string}
     */
    private function totalsPayload(int $year): array
    {
        $totals = $this->totals->forYear($year);
        $items = [];

        foreach ($totals['items'] as $item) {
            $items[] = [
                'id' => $item['id'],
                'name' => $item['name'],
                'code' => $item['code'],
                'amount' => $item['amount'],
            ];
        }

        return [
            'year' => $totals['year'],
            'items' => $items,
            'total' => $totals['total'],
        ];
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('fund-sources.index')->with('success', $message);
    }

    /**
     * @param  'deactivated'|'removed'  $result
     */
    private function retired(string $label, string $result): string
    {
        if ($result === 'removed') {
            return "{$label} removed.";
        }

        return "{$label} deactivated. It stays on file because it is in use.";
    }
}
