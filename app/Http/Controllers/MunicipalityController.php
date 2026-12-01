<?php

namespace App\Http\Controllers;

use App\Exceptions\PsgcException;
use App\Http\Requests\IndexBarangaysRequest;
use App\Http\Requests\IndexMunicipalitiesRequest;
use App\Http\Requests\StoreBarangayRequest;
use App\Http\Requests\StoreMunicipalityRequest;
use App\Http\Requests\UpdateBarangayRequest;
use App\Http\Requests\UpdateMunicipalityRequest;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Services\Lookups\LookupWriter;
use App\Services\Psgc\BarangaySync;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MunicipalityController extends Controller
{
    public function __construct(
        private LookupWriter $lookups,
        private BarangaySync $barangays,
    ) {}

    public function index(IndexMunicipalitiesRequest $request): Response
    {
        $filters = $request->filters();

        $municipalities = $request->lookupQuery()
            ->order(
                $request->lookupQuery()->constrain(
                    Municipality::query()->withCount([
                        'barangays',
                        'barangays as used_barangays_count' => function ($query): void {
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
            ->through(fn (Municipality $municipality): array => [
                'id' => $municipality->id,
                'name' => $municipality->name,
                'psgc_code' => $municipality->psgc_code,
                'barangay_count' => (int) $municipality->getAttribute('barangays_count'),
                'is_active' => $municipality->is_active,
                'in_use' => (int) $municipality->getAttribute('used_barangays_count') > 0,
            ]);

        return Inertia::render('municipalities/index', [
            'municipalities' => $municipalities,
            'filters' => $filters,
        ]);
    }

    public function store(StoreMunicipalityRequest $request): RedirectResponse
    {
        $this->lookups->create(new Municipality, 'municipality.created', [
            'name' => $request->string('name')->toString(),
            'psgc_code' => $request->string('psgc_code')->toString(),
        ], ['name', 'psgc_code']);

        return redirect()->route('municipalities.index')->with('success', 'Municipality created.');
    }

    public function update(UpdateMunicipalityRequest $request, Municipality $municipality): RedirectResponse
    {
        $this->lookups->update($municipality, 'municipality.updated', [
            'name' => $request->string('name')->toString(),
            'psgc_code' => $request->string('psgc_code')->toString(),
        ], ['name', 'psgc_code']);

        return redirect()->route('municipalities.index')->with('success', 'Municipality saved.');
    }

    public function deactivate(Municipality $municipality): RedirectResponse
    {
        $this->authorize('delete', $municipality);

        $result = $this->lookups->deactivate(
            $municipality,
            'municipality.deactivated',
            $municipality->isInUse(),
            ['name', 'psgc_code'],
        );

        $message = $result === 'removed'
            ? 'Municipality removed.'
            : 'Municipality deactivated. It stays on file because it is in use.';

        return redirect()->route('municipalities.index')->with('success', $message);
    }

    public function reactivate(Municipality $municipality): RedirectResponse
    {
        $this->authorize('update', $municipality);

        $this->lookups->reactivate($municipality, 'municipality.reactivated', ['name', 'psgc_code']);

        return redirect()->route('municipalities.index')->with('success', 'Municipality reactivated.');
    }

    public function show(IndexBarangaysRequest $request, Municipality $municipality): Response
    {
        $this->authorize('view', $municipality);

        $filters = $request->filters();

        $barangays = $request->lookupQuery()
            ->order(
                $request->lookupQuery()->constrain(
                    Barangay::query()
                        ->where('municipality_id', $municipality->id)
                        ->withCount([
                            'clients as clients_count' => function ($query): void {
                                $query->withTrashed();
                            },
                            'beneficiaries as beneficiaries_count' => function ($query): void {
                                $query->withTrashed();
                            },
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
            ->through(fn (Barangay $barangay): array => [
                'id' => $barangay->id,
                'name' => $barangay->name,
                'psgc_code' => $barangay->psgc_code,
                'is_active' => $barangay->is_active,
                'in_use' => (int) $barangay->getAttribute('clients_count')
                    + (int) $barangay->getAttribute('beneficiaries_count')
                    + (int) $barangay->getAttribute('intakes_count') > 0,
            ]);

        return Inertia::render('municipalities/show', [
            'municipality' => [
                'id' => $municipality->id,
                'name' => $municipality->name,
                'psgc_code' => $municipality->psgc_code,
                'is_active' => $municipality->is_active,
            ],
            'barangays' => $barangays,
            'filters' => $filters,
        ]);
    }

    public function storeBarangay(StoreBarangayRequest $request, Municipality $municipality): RedirectResponse
    {
        $this->authorize('update', $municipality);

        $code = $request->validated('psgc_code');

        $this->lookups->create(new Barangay, 'barangay.created', [
            'municipality_id' => $municipality->id,
            'name' => $request->string('name')->toString(),
            'psgc_code' => is_string($code) && $code !== '' ? $code : null,
        ], ['name', 'psgc_code', 'municipality_id']);

        return redirect()
            ->route('municipalities.show', $municipality)
            ->with('success', 'Barangay created.');
    }

    public function updateBarangay(UpdateBarangayRequest $request, Municipality $municipality, Barangay $barangay): RedirectResponse
    {
        $code = $request->validated('psgc_code');

        $this->lookups->update($barangay, 'barangay.updated', [
            'name' => $request->string('name')->toString(),
            'psgc_code' => is_string($code) && $code !== '' ? $code : null,
        ], ['name', 'psgc_code', 'municipality_id']);

        return redirect()
            ->route('municipalities.show', $municipality)
            ->with('success', 'Barangay saved.');
    }

    public function deactivateBarangay(Municipality $municipality, Barangay $barangay): RedirectResponse
    {
        $this->authorize('delete', $barangay);

        $result = $this->lookups->deactivate(
            $barangay,
            'barangay.deactivated',
            $barangay->isInUse(),
            ['name', 'psgc_code', 'municipality_id'],
        );

        $message = $result === 'removed'
            ? 'Barangay removed.'
            : 'Barangay deactivated. It stays on file because it is in use.';

        return redirect()
            ->route('municipalities.show', $municipality)
            ->with('success', $message);
    }

    public function reactivateBarangay(Municipality $municipality, Barangay $barangay): RedirectResponse
    {
        $this->authorize('update', $barangay);

        $this->lookups->reactivate($barangay, 'barangay.reactivated', ['name', 'psgc_code']);

        return redirect()
            ->route('municipalities.show', $municipality)
            ->with('success', 'Barangay reactivated.');
    }

    public function fetchBarangays(Municipality $municipality): RedirectResponse
    {
        $this->authorize('update', $municipality);

        try {
            $result = $this->barangays->pull($municipality);
        } catch (PsgcException $exception) {
            return redirect()
                ->route('municipalities.show', $municipality)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('municipalities.show', $municipality)
            ->with('success', $result->message());
    }
}
