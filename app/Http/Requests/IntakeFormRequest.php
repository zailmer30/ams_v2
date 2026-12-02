<?php

namespace App\Http\Requests;

use App\Enums\IntakeSource;
use App\Enums\IntakeType;
use App\Exceptions\MissingPermissionException;
use App\Models\Assistance;
use App\Models\Intake;
use App\Models\Payee;
use App\Models\User;
use App\Services\Intakes\IntakePayload;
use App\Support\IntakeCatalog;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class IntakeFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return false;
        }

        if ($this->routeIs('intakes.store')) {
            if ($this->boolean('submit') && ! $user->can('intakes.submit')) {
                throw new MissingPermissionException('intakes.submit');
            }

            return $user->can('create', Intake::class);
        }

        if ($this->routeIs('intakes.update')) {
            $intake = $this->intake();

            return $intake instanceof Intake && $user->can('update', $intake);
        }

        if ($this->routeIs('intakes.submit')) {
            if (! $user->can('intakes.submit')) {
                return false;
            }

            if (! $this->exists('client_last_name')) {
                return true;
            }

            $intake = $this->intake();

            return $intake instanceof Intake && $user->can('update', $intake);
        }

        return false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('intakes.submit') && ! $this->exists('client_last_name')) {
            return;
        }

        $this->merge($this->normalized());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if ($this->routeIs('intakes.submit') && ! $this->exists('client_last_name')) {
            return [];
        }

        $strict = $this->strict();
        $intake = $this->intake();
        $intake?->loadMissing(['client.barangay', 'beneficiary.barangay']);
        $isBeneficiary = $this->boolean('client_is_beneficiary');
        $clientBarangay = $intake?->client?->barangay_id;
        $beneficiaryBarangay = $intake?->beneficiary?->barangay_id;
        $assistanceId = $this->string('assistance_id')->toString();
        $description = $assistanceId !== ''
            ? Assistance::query()->whereKey($assistanceId)->value('description')
            : null;
        $description = is_string($description) ? $description : null;
        $activeDetails = $description === null
            ? []
            : (IntakeCatalog::DETAIL_FIELDS[$description] ?? []);

        $rules = [
            'client_id' => ['nullable', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'client_last_name' => ['required', 'string', 'max:255'],
            'client_first_name' => ['required', 'string', 'max:255'],
            'client_middle_name' => ['nullable', 'string', 'max:255'],
            'client_suffix' => ['nullable', 'string', Rule::in(IntakeCatalog::SUFFIXES)],
            'client_birthdate' => [$strict ? 'required' : 'nullable', 'date', 'before_or_equal:today'],
            'client_gender' => ['required', Rule::in(array_keys(IntakeCatalog::GENDERS))],
            'client_civil_status' => ['required', Rule::in(array_keys(IntakeCatalog::CIVIL_STATUSES))],
            'client_contact_number' => [$strict ? 'required' : 'nullable', 'regex:/^\d{10}$/'],
            'client_municipality_id' => ['required', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i', $this->activeIdRule('municipalities', $intake?->client?->barangay?->municipality_id)],
            'client_barangay_id' => ['required', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i', $this->barangayRule($this->string('client_municipality_id')->toString(), $clientBarangay)],
            'client_street' => ['nullable', 'string', 'max:255'],
            'client_occupation' => ['nullable', 'string', 'max:255'],
            'client_earning' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'client_is_beneficiary' => ['required', 'boolean'],
            'client_relationship' => [
                Rule::excludeIf($isBeneficiary),
                Rule::requiredIf(! $isBeneficiary),
                Rule::in(array_keys(IntakeCatalog::RELATIONSHIPS)),
            ],
            'beneficiary_last_name' => $this->beneficiaryText($isBeneficiary, true),
            'beneficiary_first_name' => $this->beneficiaryText($isBeneficiary, true),
            'beneficiary_middle_name' => $this->beneficiaryText($isBeneficiary, false),
            'beneficiary_suffix' => [
                Rule::excludeIf($isBeneficiary),
                'nullable',
                'string',
                Rule::in(IntakeCatalog::SUFFIXES),
            ],
            'beneficiary_birthdate' => [
                Rule::excludeIf($isBeneficiary),
                'nullable',
                'date',
                'before_or_equal:today',
            ],
            'beneficiary_gender' => [
                Rule::excludeIf($isBeneficiary),
                Rule::requiredIf(! $isBeneficiary),
                Rule::in(array_keys(IntakeCatalog::GENDERS)),
            ],
            'beneficiary_civil_status' => [
                Rule::excludeIf($isBeneficiary),
                Rule::requiredIf(! $isBeneficiary),
                Rule::in(array_keys(IntakeCatalog::CIVIL_STATUSES)),
            ],
            'beneficiary_contact_number' => [
                Rule::excludeIf($isBeneficiary),
                'nullable',
                'regex:/^\d{10}$/',
            ],
            'beneficiary_municipality_id' => [
                Rule::excludeIf($isBeneficiary),
                'required',
                'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i',
                $this->activeIdRule('municipalities', $intake?->beneficiary?->barangay?->municipality_id),
            ],
            'beneficiary_barangay_id' => [
                Rule::excludeIf($isBeneficiary),
                'required',
                'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i',
                $this->barangayRule($this->string('beneficiary_municipality_id')->toString(), $beneficiaryBarangay),
            ],
            'beneficiary_street' => $this->beneficiaryText($isBeneficiary, false),
            'beneficiary_occupation' => $this->beneficiaryText($isBeneficiary, false),
            'beneficiary_earnings' => [
                Rule::excludeIf($isBeneficiary),
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'decimal:0,2',
            ],
            'beneficiary_same_address' => ['sometimes', 'boolean'],
            'family' => ['nullable', 'array', 'max:30'],
            'family.*.name' => ['required', 'string', 'max:255'],
            'family.*.gender' => ['nullable', 'string', 'max:50'],
            'family.*.civil_status' => ['nullable', 'string', 'max:50'],
            'family.*.relationship' => ['nullable', 'string', 'max:100'],
            'family.*.education' => ['nullable', Rule::in(array_keys(IntakeCatalog::EDUCATION))],
            'family.*.occupation' => ['nullable', 'string', 'max:255'],
            'family.*.income' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'sub_category' => ['nullable', 'array'],
            'sub_category.*' => ['string', Rule::in(array_keys(IntakeCatalog::SECTORS))],
            'disability' => ['nullable', Rule::in(array_keys(IntakeCatalog::DISABILITIES))],
            'assistance_id' => ['nullable', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i', $this->activeIdRule('assistances', $intake?->assistance_id)],
            'payee_id' => [
                $strict && $description === 'hospital' ? 'required' : 'nullable',
                'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i',
                $this->payeeRule($description, $intake?->payee_id),
            ],
            'fund_source_id' => ['nullable', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i', $this->activeIdRule('fund_sources', $intake?->fund_source_id)],
            'reviewed_by' => ['nullable', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i', $this->reviewerRule()],
            'assistance_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'details' => ['nullable', 'array'],
            'intake_type' => [$strict ? 'required' : 'nullable', Rule::enum(IntakeType::class)],
            'intake_source' => [$strict ? 'required' : 'nullable', Rule::enum(IntakeSource::class)],
            'material_assistance' => ['nullable', Rule::in(array_keys(IntakeCatalog::MATERIALS))],
            'psychosocial_support' => ['nullable', Rule::in(array_keys(IntakeCatalog::PSYCHOSOCIAL))],
            'referral' => ['nullable', 'string', 'max:2000'],
            'intake_record' => [$strict ? 'required' : 'nullable', 'array', ...($strict ? ['min:1'] : [])],
            'intake_record.*' => ['string', Rule::in(array_keys(IntakeCatalog::DOCUMENTS))],
            'privacy_consent' => $strict ? ['accepted'] : ['nullable', 'boolean'],
            'information_confirmed' => ['nullable', 'boolean'],
        ];

        foreach (array_keys(IntakeCatalog::DETAIL_LABELS) as $key) {
            $applies = in_array($key, $activeDetails, true);
            $rules['details.'.$key] = array_merge(
                [$strict && $applies ? 'required' : 'nullable'],
                IntakeCatalog::detailRule($key),
            );
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_contact_number.regex' => 'Enter all 10 digits after +63, e.g. 917 123 4567.',
            'client_contact_number.required' => 'Enter all 10 digits after +63, e.g. 917 123 4567.',
            'beneficiary_contact_number.regex' => 'Enter all 10 digits after +63, e.g. 917 123 4567.',
            'client_barangay_id.exists' => 'Choose an active barangay in the selected municipality.',
            'beneficiary_barangay_id.exists' => 'Choose an active barangay in the selected municipality.',
            'privacy_consent.accepted' => 'Confirm that the client gave data privacy consent.',
        ];
    }

    public function payload(): IntakePayload
    {
        return IntakePayload::fromValidated($this->validated());
    }

    public function strict(): bool
    {
        if ($this->boolean('submit')) {
            return true;
        }

        return $this->routeIs('intakes.submit') && $this->exists('client_last_name');
    }

    /**
     * @return array<string, mixed>
     */
    private function normalized(): array
    {
        $isBeneficiary = $this->boolish($this->input('client_is_beneficiary'), true);
        $sameAddress = $this->boolish($this->input('beneficiary_same_address'), false);

        $clientMunicipality = $this->input('client_municipality_id');
        $clientBarangay = $this->input('client_barangay_id');
        $clientStreet = $this->input('client_street');

        $normalized = [
            'client_id' => $this->emptyToNull($this->input('client_id')),
            'client_last_name' => $this->trimString($this->input('client_last_name')),
            'client_first_name' => $this->trimString($this->input('client_first_name')),
            'client_middle_name' => $this->trimString($this->input('client_middle_name')),
            'client_suffix' => $this->trimString($this->input('client_suffix')),
            'client_birthdate' => $this->emptyToNull($this->input('client_birthdate')),
            'client_gender' => $this->emptyToNull($this->input('client_gender')),
            'client_civil_status' => $this->emptyToNull($this->input('client_civil_status')),
            'client_contact_number' => $this->mobile($this->input('client_contact_number')),
            'client_municipality_id' => $this->emptyToNull($clientMunicipality),
            'client_barangay_id' => $this->emptyToNull($clientBarangay),
            'client_street' => $this->trimString($clientStreet),
            'client_occupation' => $this->trimString($this->input('client_occupation')),
            'client_earning' => $this->money($this->input('client_earning')),
            'client_is_beneficiary' => $isBeneficiary,
            'client_relationship' => $this->emptyToNull($this->input('client_relationship')),
            'beneficiary_same_address' => $sameAddress,
            'beneficiary_last_name' => $this->trimString($this->input('beneficiary_last_name')),
            'beneficiary_first_name' => $this->trimString($this->input('beneficiary_first_name')),
            'beneficiary_middle_name' => $this->trimString($this->input('beneficiary_middle_name')),
            'beneficiary_suffix' => $this->trimString($this->input('beneficiary_suffix')),
            'beneficiary_birthdate' => $this->emptyToNull($this->input('beneficiary_birthdate')),
            'beneficiary_gender' => $this->emptyToNull($this->input('beneficiary_gender')),
            'beneficiary_civil_status' => $this->emptyToNull($this->input('beneficiary_civil_status')),
            'beneficiary_contact_number' => $this->mobile($this->input('beneficiary_contact_number')),
            'beneficiary_municipality_id' => $this->emptyToNull($this->input('beneficiary_municipality_id')),
            'beneficiary_barangay_id' => $this->emptyToNull($this->input('beneficiary_barangay_id')),
            'beneficiary_street' => $this->trimString($this->input('beneficiary_street')),
            'beneficiary_occupation' => $this->trimString($this->input('beneficiary_occupation')),
            'beneficiary_earnings' => $this->money($this->input('beneficiary_earnings')),
            'family' => $this->familyRows($this->input('family')),
            'sub_category' => $this->stringList($this->input('sub_category')),
            'disability' => $this->emptyToNull($this->input('disability')),
            'assistance_id' => $this->emptyToNull($this->input('assistance_id')),
            'payee_id' => $this->emptyToNull($this->input('payee_id')),
            'fund_source_id' => $this->emptyToNull($this->input('fund_source_id')),
            'reviewed_by' => $this->emptyToNull($this->input('reviewed_by')),
            'assistance_amount' => $this->money($this->input('assistance_amount')),
            'details' => $this->detailRows($this->input('details')),
            'intake_type' => $this->emptyToNull($this->input('intake_type')),
            'intake_source' => $this->emptyToNull($this->input('intake_source')),
            'material_assistance' => $this->emptyToNull($this->input('material_assistance')),
            'psychosocial_support' => $this->emptyToNull($this->input('psychosocial_support')),
            'referral' => $this->trimString($this->input('referral')),
            'intake_record' => $this->stringList($this->input('intake_record')),
            'privacy_consent' => $this->boolish($this->input('privacy_consent'), false),
            'information_confirmed' => $this->boolish($this->input('information_confirmed'), false),
        ];

        if (! $isBeneficiary && $sameAddress) {
            $normalized['beneficiary_municipality_id'] = $normalized['client_municipality_id'];
            $normalized['beneficiary_barangay_id'] = $normalized['client_barangay_id'];
            $normalized['beneficiary_street'] = $normalized['client_street'];
        }

        return $normalized;
    }

    private function intake(): ?Intake
    {
        $intake = $this->route('intake');

        return $intake instanceof Intake ? $intake : null;
    }

    /**
     * Active lookup row, or the id already stored on this intake.
     */
    private function activeIdRule(string $table, ?string $currentId): Exists
    {
        return Rule::exists($table, 'id')->where(function (Builder $query) use ($currentId): void {
            $query->whereNull('deleted_at')->where(function (Builder $query) use ($currentId): void {
                $query->where('is_active', true);

                if ($currentId !== null) {
                    $query->orWhere('id', $currentId);
                }
            });
        });
    }

    /**
     * Barangay must belong to the posted municipality. Only active barangays,
     * plus the barangay already saved on this intake.
     */
    private function barangayRule(string $municipalityId, ?string $currentId): Exists
    {
        return Rule::exists('barangays', 'id')->where(function (Builder $query) use ($municipalityId, $currentId): void {
            $query->where('municipality_id', $municipalityId)
                ->whereNull('deleted_at')
                ->where(function (Builder $query) use ($currentId): void {
                    $query->where('is_active', true);

                    if ($currentId !== null) {
                        $query->orWhere('id', $currentId);
                    }
                });
        });
    }

    private function payeeRule(?string $description, ?string $currentId): Exists
    {
        return Rule::exists('payees', 'id')->where(function (Builder $query) use ($description, $currentId): void {
            $query->whereNull('deleted_at')->where(function (Builder $query) use ($currentId): void {
                $query->where('is_active', true);

                if ($currentId !== null) {
                    $query->orWhere('id', $currentId);
                }
            });

            if (is_string($description) && in_array($description, Payee::TYPES, true)) {
                $query->where(function (Builder $query) use ($description, $currentId): void {
                    $query->where('payee_type', $description);

                    if ($currentId !== null) {
                        $query->orWhere('id', $currentId);
                    }
                });
            }
        });
    }

    private function reviewerRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            $reviewer = User::query()->find($value);

            if (! $reviewer instanceof User || $reviewer->deactivated_at !== null || ! $reviewer->can('intakes.approve')) {
                $fail('Choose an active reviewer.');
            }
        };
    }

    /**
     * @return list<mixed>
     */
    private function beneficiaryText(bool $isBeneficiary, bool $required): array
    {
        return [
            Rule::excludeIf($isBeneficiary),
            $required ? Rule::requiredIf(! $isBeneficiary) : 'nullable',
            'string',
            'max:255',
        ];
    }

    private function emptyToNull(mixed $value): mixed
    {
        if ($value === '' || $value === []) {
            return null;
        }

        return $value;
    }

    private function trimString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function boolish(mixed $value, bool $default): bool
    {
        if ($value === null) {
            return $default;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        if (is_string($value)) {
            $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            return $parsed ?? $default;
        }

        return $default;
    }

    private function mobile(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

        if (str_starts_with($digits, '63') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = substr($digits, 1);
        }

        return $digits === '' ? null : $digits;
    }

    private function money(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $clean = str_replace([',', '₱', ' ', 'PHP'], '', trim($value));

        return $clean === '' ? null : $clean;
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = [];

        foreach ($value as $item) {
            if (is_string($item) && trim($item) !== '') {
                $items[] = trim($item);
            }
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function familyRows(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $rows = [];

        foreach ($value as $row) {
            if (! is_array($row)) {
                continue;
            }

            $normalized = [
                'name' => $this->trimString($row['name'] ?? null),
                'gender' => $this->trimString($row['gender'] ?? null),
                'civil_status' => $this->trimString($row['civil_status'] ?? null),
                'relationship' => $this->trimString($row['relationship'] ?? null),
                'education' => $this->emptyToNull($row['education'] ?? null),
                'occupation' => $this->trimString($row['occupation'] ?? null),
                'income' => $this->money($row['income'] ?? null),
            ];

            $filled = array_filter($normalized, fn (mixed $item): bool => $item !== null && $item !== '');

            if ($filled === []) {
                continue;
            }

            $rows[] = $normalized;
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function detailRows(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $details = [];

        foreach (array_keys(IntakeCatalog::DETAIL_LABELS) as $key) {
            if (! array_key_exists($key, $value)) {
                continue;
            }

            $item = $value[$key];
            $details[$key] = $key === 'bill'
                ? $this->money($item)
                : $this->trimString(is_scalar($item) ? (string) $item : null);
        }

        return $details;
    }
}
