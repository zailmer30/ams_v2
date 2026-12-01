<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexAssistancesRequest;
use App\Http\Requests\StoreAssistanceRequest;
use App\Http\Requests\UpdateAssistanceRequest;
use App\Models\Assistance;
use App\Services\Lookups\LookupWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AssistanceController extends Controller
{
    public function __construct(private LookupWriter $lookups) {}

    public function index(IndexAssistancesRequest $request): Response
    {
        $filters = $request->filters();

        $assistances = $request->lookupQuery()
            ->order(
                $request->lookupQuery()->constrain(
                    Assistance::query()->withCount([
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
            ->through(fn (Assistance $assistance): array => [
                'id' => $assistance->id,
                'name' => $assistance->name,
                'slug' => $assistance->slug,
                'description' => $assistance->description,
                'problem_presented' => $assistance->problem_presented,
                'is_active' => $assistance->is_active,
                'in_use' => (int) $assistance->getAttribute('intakes_count') > 0,
            ]);

        return Inertia::render('assistances/index', [
            'assistances' => $assistances,
            'filters' => $filters,
            'descriptionOptions' => $this->descriptionOptions(),
        ]);
    }

    public function store(StoreAssistanceRequest $request): RedirectResponse
    {
        $name = $request->string('name')->toString();

        $this->lookups->create(new Assistance, 'assistance.created', [
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
            'description' => $request->validated('description'),
            'problem_presented' => $request->string('problem_presented')->toString(),
        ], ['name', 'slug', 'description', 'problem_presented']);

        return redirect()->route('assistances.index')->with('success', 'Assistance created.');
    }

    public function update(UpdateAssistanceRequest $request, Assistance $assistance): RedirectResponse
    {
        $this->lookups->update($assistance, 'assistance.updated', [
            'name' => $request->string('name')->toString(),
            'description' => $request->validated('description'),
            'problem_presented' => $request->string('problem_presented')->toString(),
        ], ['name', 'slug', 'description', 'problem_presented']);

        return redirect()->route('assistances.index')->with('success', 'Assistance saved.');
    }

    public function deactivate(Assistance $assistance): RedirectResponse
    {
        $this->authorize('delete', $assistance);

        $result = $this->lookups->deactivate(
            $assistance,
            'assistance.deactivated',
            $assistance->isInUse(),
            ['name', 'slug', 'description', 'problem_presented'],
        );

        $message = $result === 'removed'
            ? 'Assistance removed.'
            : 'Assistance deactivated. It stays on file because it is in use.';

        return redirect()->route('assistances.index')->with('success', $message);
    }

    public function reactivate(Assistance $assistance): RedirectResponse
    {
        $this->authorize('update', $assistance);

        $this->lookups->reactivate($assistance, 'assistance.reactivated', ['name', 'slug']);

        return redirect()->route('assistances.index')->with('success', 'Assistance reactivated.');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function descriptionOptions(): array
    {
        $options = [];

        foreach (Assistance::DESCRIPTIONS as $value) {
            $options[] = [
                'value' => $value,
                'label' => ucfirst($value),
            ];
        }

        return $options;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'assistance';
        $slug = $base;
        $suffix = 2;

        while (Assistance::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
