<?php

namespace App\Http\Controllers;

use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use App\Enums\ReportDocument;
use App\Http\Requests\IndexReportsRequest;
use App\Models\Assistance;
use App\Models\Intake;
use App\Services\Intakes\IntakeListing;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __construct(private IntakeListing $listing) {}

    public function index(IndexReportsRequest $request): Response
    {
        $filters = $request->filters();

        $intakes = $this->listing
            ->decorate($request->order($request->constrain(Intake::query())))
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Intake $intake): array => $this->listing->row($intake));

        $unfiltered = $request->constrain(Intake::query(), false);

        return Inertia::render('reports/index', [
            'intakes' => $intakes,
            'tabCounts' => $this->listing->tabCounts($unfiltered),
            'byType' => $this->byType($unfiltered),
            'documents' => ReportDocument::options(),
            'filters' => $filters,
            'options' => [
                ...$this->listing->options(),
                'assistances' => $this->assistanceOptions(),
            ],
        ]);
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function assistanceOptions(): array
    {
        $options = [];

        foreach (Assistance::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']) as $assistance) {
            $options[] = [
                'id' => $assistance->id,
                'name' => $assistance->name,
            ];
        }

        return $options;
    }

    /**
     * Money follows the fund-total rule: only Approved and Released count.
     *
     * @param  Builder<Intake>  $query
     * @return list<array{key: string, name: string, count: int, amount: string}>
     */
    private function byType(Builder $query): array
    {
        $rows = (clone $query)
            ->reorder()
            ->whereIn('intakes.status', [IntakeStatus::Approved->value, IntakeStatus::Released->value])
            ->selectRaw('intakes.intake_type as intake_type, COUNT(*) as intake_count, COALESCE(SUM(intakes.assistance_amount), 0) as amount')
            ->groupBy('intakes.intake_type')
            ->toBase()
            ->get();

        $indexed = [];

        foreach ($rows as $row) {
            if (is_string($row->intake_type) && $row->intake_type !== '') {
                $indexed[$row->intake_type] = [
                    'count' => (int) $row->intake_count,
                    'amount' => number_format((float) $row->amount, 2, '.', ''),
                ];
            }
        }

        $items = [];

        foreach (IntakeType::cases() as $type) {
            $items[] = [
                'key' => $type->value,
                'name' => $type->label(),
                'count' => $indexed[$type->value]['count'] ?? 0,
                'amount' => $indexed[$type->value]['amount'] ?? '0.00',
            ];
        }

        return $items;
    }
}
