<?php

namespace App\Services\Reports;

use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use App\Models\Assistance;
use App\Models\Barangay;
use App\Models\Beneficiary;
use App\Models\Client;
use App\Models\FamilyMember;
use App\Models\Intake;
use App\Models\Municipality;
use App\Models\Payee;
use App\Models\Setting;
use App\Models\User;
use App\Services\Intakes\AssessmentText;
use App\Support\ApplicationSettings;
use App\Support\IntakeCatalog;
use Carbon\CarbonInterface;
use Illuminate\Support\Number;

/**
 * Flattens one intake into the strings the printouts show, so the Blade
 * views hold layout only. Fixes the old AMS issues listed in
 * docs/qa/PARITY_REFERENCE.md section 5 instead of copying them.
 */
class ReportData
{
    public function __construct(private AssessmentText $assessment) {}

    /**
     * @return array<string, mixed>
     */
    public function for(Intake $intake): array
    {
        $intake->loadMissing([
            'client.barangay.municipality',
            'beneficiary.barangay.municipality',
            'assistance',
            'fundSource',
            'payee',
            'processedBy',
            'reviewedBy',
            'familyMembers',
        ]);

        $client = $intake->client;
        $beneficiary = $intake->beneficiary;
        $clientPerson = $this->person($client, $client->earning);
        $beneficiaryPerson = $beneficiary instanceof Beneficiary
            ? $this->person($beneficiary, $beneficiary->beneficiary_earnings)
            : $clientPerson;
        $issuedOn = $this->local($intake->approved_at) ?? $this->local(now());
        $encodedAt = $this->local($intake->created_at) ?? $this->local(now());
        $assistance = $intake->assistance;

        return [
            'control_number' => $intake->control_number ?? '',
            'type' => $intake->intake_type?->value,
            'type_label' => $this->typeLabel($intake->intake_type),
            'source' => $intake->intake_source?->value,
            'is_returning' => $this->isReturning($intake),
            'encoded_time' => $encodedAt?->format('g:i A') ?? '',
            'encoded_month' => $encodedAt?->format('m') ?? '',
            'encoded_day' => $encodedAt?->format('d') ?? '',
            'encoded_year' => $encodedAt?->format('Y') ?? '',
            'issued_date' => $issuedOn?->format('F j, Y') ?? '',
            'issued_short' => $issuedOn?->format('m/d/Y') ?? '',
            'issued_day' => $issuedOn?->format('j') ?? '',
            'issued_suffix' => $issuedOn?->format('S') ?? '',
            'issued_month_year' => $issuedOn?->format('F Y') ?? '',
            'beneficiary' => $beneficiaryPerson,
            'representative' => $beneficiary instanceof Beneficiary
                ? [...$clientPerson, 'relationship' => $this->option(IntakeCatalog::RELATIONSHIPS, $beneficiary->relationship)]
                : null,
            'client_name' => $clientPerson['full_name'],
            'client_name_last_first' => $clientPerson['last_first'],
            'client_age' => $clientPerson['age'],
            'client_residence' => $clientPerson['residence'],
            'beneficiary_name' => $beneficiaryPerson['full_name'],
            'beneficiary_residence' => $beneficiaryPerson['residence'],
            'beneficiary_label' => $assistance instanceof Assistance && $assistance->description === 'burial'
                ? 'the late'
                : 'the patient',
            'family' => $this->family($intake),
            'sectors' => $this->checklist(IntakeCatalog::SECTORS, $this->tokens($intake->sub_category)),
            'disability' => $intake->disability === null ? '' : $this->option(IntakeCatalog::DISABILITIES, $intake->disability),
            'records' => $this->labels(IntakeCatalog::DOCUMENTS, $this->tokens($intake->intake_record)),
            'assistances' => $this->assistances($intake),
            'materials' => $this->checklist(IntakeCatalog::MATERIALS, $intake->material_assistance === null ? [] : [$intake->material_assistance]),
            'psychosocial' => $this->checklist(IntakeCatalog::PSYCHOSOCIAL, $intake->psychosocial_support === null ? [] : [$intake->psychosocial_support]),
            'referral' => $intake->referral ?? '',
            'assessment' => $assistance instanceof Assistance ? $this->assessment->forIntake($intake) : '',
            'assistance_name' => $assistance instanceof Assistance ? $assistance->name : '',
            'amount' => $this->currency($intake->assistance_amount),
            'amount_plain' => number_format((float) ($intake->assistance_amount ?? 0), 2),
            'amount_words' => $this->words($intake->assistance_amount),
            'fund_source_title' => $intake->fundSource->title ?? '',
            'fund_source_code' => $intake->fundSource->code ?? '',
            'payee' => $this->payee($intake->payee),
            'processed_by' => $intake->processedBy instanceof User ? $intake->processedBy->name : '',
            'reviewed_by' => $intake->reviewedBy instanceof User ? $intake->reviewedBy->name : '',
            'signatories' => $this->signatories(),
            'province' => IntakeCatalog::PROVINCE,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function person(Client|Beneficiary $person, ?string $earnings): array
    {
        $barangay = $person->barangay;
        $municipality = $barangay instanceof Barangay ? $barangay->municipality : null;
        $barangayName = $barangay instanceof Barangay ? $barangay->name : '';
        $municipalityName = $municipality instanceof Municipality ? $municipality->name : '';
        $birthdate = $person->birthdate;
        $middleInitial = is_string($person->middle_name) && $person->middle_name !== ''
            ? ' '.mb_substr($person->middle_name, 0, 1).'.'
            : '';
        $suffix = is_string($person->suffix) && $person->suffix !== '' ? ' '.$person->suffix : '';
        $residence = array_filter([
            $barangayName === '' ? '' : 'Barangay '.$barangayName,
            $municipalityName,
            IntakeCatalog::PROVINCE,
        ], fn (string $part): bool => $part !== '');

        return [
            'last_name' => $person->last_name,
            'first_name' => $person->first_name,
            'middle_name' => $person->middle_name ?? '',
            'suffix' => $person->suffix ?? '',
            'full_name' => trim($person->first_name.$middleInitial.' '.$person->last_name.$suffix),
            'last_first' => trim($person->last_name.$suffix.', '.$person->first_name.$middleInitial),
            'street' => $person->street ?? '',
            'barangay' => $barangayName,
            'municipality' => $municipalityName,
            'residence' => implode(', ', $residence),
            'contact_number' => $this->mobile($person->contact_number),
            'birthdate' => $birthdate instanceof CarbonInterface ? $birthdate->format('m/d/Y') : '',
            'age' => $birthdate instanceof CarbonInterface ? (string) (int) $birthdate->diffInYears(now()) : '',
            'gender' => $this->option(IntakeCatalog::GENDERS, $person->gender),
            'civil_status' => $this->option(IntakeCatalog::CIVIL_STATUSES, $person->civil_status),
            'occupation' => $person->occupation ?? '',
            'earnings' => $earnings === null ? '' : $this->currency($earnings),
        ];
    }

    /**
     * Numbers are stored as the 10 digits after +63.
     */
    private function mobile(?string $number): string
    {
        if ($number === null) {
            return '';
        }

        return preg_match('/^\d{10}$/', $number) === 1 ? '0'.$number : $number;
    }

    private function isReturning(Intake $intake): bool
    {
        return Intake::query()
            ->whereKeyNot($intake->getKey())
            ->where('client_id', $intake->client_id)
            ->where('status', '!=', IntakeStatus::Draft->value)
            ->where('created_at', '<=', $intake->created_at ?? now())
            ->exists();
    }

    /**
     * @return list<array<string, string>>
     */
    private function family(Intake $intake): array
    {
        $rows = [];

        foreach ($intake->familyMembers->sortBy('created_at') as $member) {
            /** @var FamilyMember $member */
            $rows[] = [
                'name' => $member->name,
                'gender' => $member->gender === null ? '' : $this->option(IntakeCatalog::GENDERS, $member->gender),
                'civil_status' => $member->civil_status === null ? '' : $this->option(IntakeCatalog::CIVIL_STATUSES, $member->civil_status),
                'relationship' => $member->relationship === null ? '' : $this->option(IntakeCatalog::RELATIONSHIPS, $member->relationship),
                'education' => $member->education === null ? '' : $this->option(IntakeCatalog::EDUCATION, $member->education),
                'occupation' => $member->occupation ?? '',
                'income' => $member->income === null ? '' : $this->currency($member->income),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{label: string, checked: bool}>
     */
    private function assistances(Intake $intake): array
    {
        $rows = [];
        $assistances = Assistance::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $intake->assistance_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        foreach ($assistances as $assistance) {
            $rows[] = [
                'label' => $assistance->name,
                'checked' => $assistance->id === $intake->assistance_id,
            ];
        }

        return $rows;
    }

    /**
     * @return array{name: string, signatory_name: string, signatory_designation: string, address_lines: list<string>}
     */
    private function payee(?Payee $payee): array
    {
        if (! $payee instanceof Payee) {
            return ['name' => '', 'signatory_name' => '', 'signatory_designation' => '', 'address_lines' => []];
        }

        $parts = array_values(array_filter(
            array_map('trim', explode(',', $payee->address ?? '')),
            fn (string $part): bool => $part !== '',
        ));
        $half = (int) ceil(count($parts) / 2);
        $lines = array_values(array_filter([
            implode(', ', array_slice($parts, 0, $half)),
            implode(', ', array_slice($parts, $half)),
        ], fn (string $line): bool => $line !== ''));

        return [
            'name' => $payee->name,
            'signatory_name' => $payee->signatory_name ?? '',
            'signatory_designation' => $payee->signatory_designation ?? '',
            'address_lines' => $lines,
        ];
    }

    /**
     * @return array<string, array{name: string, title: string}>
     */
    private function signatories(): array
    {
        $values = Setting::query()
            ->whereIn('key', array_keys(ApplicationSettings::LABELS))
            ->pluck('value', 'key');
        $signatories = [];

        foreach (array_keys(ApplicationSettings::LABELS) as $key) {
            $value = $values->get($key);
            $signatories[$key] = [
                'name' => is_string($value) ? $value : '',
                'title' => ApplicationSettings::title($key),
            ];
        }

        return $signatories;
    }

    /**
     * @param  array<string, string>  $options
     * @param  list<string>  $selected
     * @return list<array{label: string, checked: bool}>
     */
    private function checklist(array $options, array $selected): array
    {
        $rows = [];

        foreach ($options as $value => $label) {
            $rows[] = ['label' => $label, 'checked' => in_array((string) $value, $selected, true)];
        }

        return $rows;
    }

    /**
     * @param  array<string, string>  $options
     * @param  list<string>  $selected
     * @return list<string>
     */
    private function labels(array $options, array $selected): array
    {
        $labels = [];

        foreach ($selected as $value) {
            $labels[] = $this->option($options, $value);
        }

        return $labels;
    }

    /**
     * @param  list<string>|array<string, mixed>|null  $value
     * @return list<string>
     */
    private function tokens(?array $value): array
    {
        if ($value === null) {
            return [];
        }

        return array_values(array_filter($value, 'is_string'));
    }

    /**
     * @param  array<string, string>  $options
     */
    private function option(array $options, string $value): string
    {
        return $options[$value] ?? ucwords(str_replace(['_', '-'], ' ', $value));
    }

    private function typeLabel(?IntakeType $type): string
    {
        return match ($type) {
            IntakeType::GuaranteeLetter => 'Guarantee Letter',
            IntakeType::CashAdvance => 'Cash',
            IntakeType::Cheque => 'Cheque',
            null => '',
        };
    }

    private function currency(?string $amount): string
    {
        $formatted = Number::currency((float) ($amount ?? 0), 'PHP');

        return is_string($formatted) ? $formatted : 'PHP '.number_format((float) ($amount ?? 0), 2);
    }

    /**
     * "TWELVE THOUSAND FIVE HUNDRED PESOS AND 75/100", the cheque style
     * used for pesos and centavos.
     */
    private function words(?string $amount): string
    {
        $value = round((float) ($amount ?? 0), 2);
        $pesos = (int) floor($value);
        $centavos = (int) round(($value - $pesos) * 100);
        $spelled = Number::spell($pesos);
        $words = strtoupper(is_string($spelled) ? $spelled : (string) $pesos).' PESOS';

        if ($centavos > 0) {
            $words .= sprintf(' AND %02d/100', $centavos);
        }

        return str_replace('-', ' ', $words);
    }

    private function local(?CarbonInterface $moment): ?CarbonInterface
    {
        return $moment?->copy()->timezone((string) config('intakes.timezone', 'Asia/Manila'));
    }
}
