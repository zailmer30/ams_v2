<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexPayeesRequest;
use App\Http\Requests\StorePayeeRequest;
use App\Http\Requests\UpdatePayeeRequest;
use App\Models\Payee;
use App\Services\Lookups\LookupWriter;
use App\Services\Payees\PayeeLogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PayeeController extends Controller
{
    public function __construct(
        private LookupWriter $lookups,
        private PayeeLogo $logos,
    ) {}

    public function index(IndexPayeesRequest $request): Response
    {
        $filters = $request->filters();

        $payees = $request->lookupQuery()
            ->order(
                $request->lookupQuery()->constrain(
                    Payee::query()->withCount([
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
            ->through(fn (Payee $payee): array => [
                'id' => $payee->id,
                'name' => $payee->name,
                'title' => $payee->title,
                'address' => $payee->address,
                'signatory_name' => $payee->signatory_name,
                'signatory_designation' => $payee->signatory_designation,
                'payee_type' => $payee->payee_type,
                'logo_url' => $payee->logoUrl(),
                'is_active' => $payee->is_active,
                'in_use' => (int) $payee->getAttribute('intakes_count') > 0,
            ]);

        return Inertia::render('payees/index', [
            'payees' => $payees,
            'filters' => $filters,
            'payeeTypes' => $this->payeeTypes(),
        ]);
    }

    public function store(StorePayeeRequest $request): RedirectResponse
    {
        $logoPath = $this->storedLogo($request);

        try {
            $attributes = $this->attributes($request);

            if ($logoPath !== null) {
                $attributes['logo_path'] = $logoPath;
            }

            $this->lookups->create(new Payee, 'payee.created', $attributes, $this->keys());
        } catch (Throwable $exception) {
            $this->logos->delete($logoPath);

            throw $exception;
        }

        return redirect()->route('payees.index')->with('success', 'Payee created.');
    }

    public function update(UpdatePayeeRequest $request, Payee $payee): RedirectResponse
    {
        $logoPath = $this->storedLogo($request);
        $previous = is_string($payee->logo_path) ? $payee->logo_path : null;
        $remove = $logoPath === null && $request->boolean('remove_logo');

        try {
            $attributes = $this->attributes($request);

            if ($logoPath !== null) {
                $attributes['logo_path'] = $logoPath;
            } elseif ($remove) {
                $attributes['logo_path'] = null;
            }

            $this->lookups->update($payee, 'payee.updated', $attributes, $this->keys());
        } catch (Throwable $exception) {
            $this->logos->delete($logoPath);

            throw $exception;
        }

        if ($logoPath !== null || $remove) {
            $this->logos->delete($previous);
        }

        return redirect()->route('payees.index')->with('success', 'Payee saved.');
    }

    public function deactivate(Payee $payee): RedirectResponse
    {
        $this->authorize('delete', $payee);

        $result = $this->lookups->deactivate($payee, 'payee.deactivated', $payee->isInUse(), $this->keys());

        $message = $result === 'removed'
            ? 'Payee removed.'
            : 'Payee deactivated. It stays on file because it is in use.';

        return redirect()->route('payees.index')->with('success', $message);
    }

    public function reactivate(Payee $payee): RedirectResponse
    {
        $this->authorize('update', $payee);

        $this->lookups->reactivate($payee, 'payee.reactivated', $this->keys());

        return redirect()->route('payees.index')->with('success', 'Payee reactivated.');
    }

    /**
     * @return list<string>
     */
    private function keys(): array
    {
        return ['name', 'title', 'address', 'signatory_name', 'signatory_designation', 'payee_type', 'logo_path'];
    }

    private function storedLogo(StorePayeeRequest|UpdatePayeeRequest $request): ?string
    {
        $file = $request->file('logo');

        return $file instanceof UploadedFile ? $this->logos->store($file) : null;
    }

    /**
     * @return array{name: string, title: string|null, address: string|null, signatory_name: string|null, signatory_designation: string|null, payee_type: string|null, logo_path?: string|null}
     */
    private function attributes(StorePayeeRequest|UpdatePayeeRequest $request): array
    {
        $validated = $request->validated();

        return [
            'name' => is_string($validated['name'] ?? null) ? $validated['name'] : '',
            'title' => $this->nullableString($validated['title'] ?? null),
            'address' => $this->nullableString($validated['address'] ?? null),
            'signatory_name' => $this->nullableString($validated['signatory_name'] ?? null),
            'signatory_designation' => $this->nullableString($validated['signatory_designation'] ?? null),
            'payee_type' => $this->nullableString($validated['payee_type'] ?? null),
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function payeeTypes(): array
    {
        $options = [];

        foreach (Payee::TYPES as $value) {
            $options[] = [
                'value' => $value,
                'label' => ucfirst($value),
            ];
        }

        return $options;
    }
}
