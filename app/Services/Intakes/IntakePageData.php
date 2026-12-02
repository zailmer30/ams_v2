<?php

namespace App\Services\Intakes;

use App\Enums\IntakeSource;
use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use App\Enums\ReportDocument;
use App\Models\Assistance;
use App\Models\Barangay;
use App\Models\Beneficiary;
use App\Models\Client;
use App\Models\FamilyMember;
use App\Models\FundSource;
use App\Models\Intake;
use App\Models\Municipality;
use App\Models\Payee;
use App\Models\User;
use App\Support\IntakeCatalog;
use Illuminate\Http\Request;

class IntakePageData
{
    public function __construct(private AssessmentText $assessment) {}

    /**
     * @return array<string, mixed>
     */
    public function wizard(Request $request, ?Intake $intake): array
    {
        if ($intake instanceof Intake) {
            $intake->loadMissing([
                'client.barangay.municipality',
                'beneficiary.barangay.municipality',
                'familyMembers',
                'assistance',
                'fundSource',
                'payee',
            ]);
        }

        return [
            'intake' => $intake instanceof Intake ? $this->meta($intake) : null,
            'form' => $intake instanceof Intake ? $this->form($intake) : $this->blankForm(),
            'lookups' => $this->lookups($intake),
            'step' => $this->step($request),
            'clientMatches' => $this->clientMatches($request->string('client_q')->toString()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(Intake $intake): array
    {
        $intake->loadMissing([
            'client',
            'beneficiary',
            'assistance',
            'fundSource',
            'payee',
        ]);

        return [
            'id' => $intake->id,
            'control_number' => $intake->control_number,
            'status' => $intake->status->label(),
            'client_name' => $this->personName(
                $intake->client->first_name,
                $intake->client->middle_name,
                $intake->client->last_name,
                $intake->client->suffix,
            ),
            'beneficiary_name' => $intake->beneficiary instanceof Beneficiary
                ? $this->personName(
                    $intake->beneficiary->first_name,
                    $intake->beneficiary->middle_name,
                    $intake->beneficiary->last_name,
                    $intake->beneficiary->suffix,
                )
                : null,
            'client_is_beneficiary' => $intake->beneficiary_id === null,
            'assistance_amount' => $intake->assistance_amount,
            'intake_type' => $intake->intake_type?->label(),
            'intake_source' => $intake->intake_source?->label(),
            'assistance' => $intake->assistance?->name,
            'fund_source' => $intake->fundSource?->title,
            'payee' => $intake->payee?->name,
            'assessment' => $this->savedAssessment($intake),
            'editable' => in_array($intake->status, [IntakeStatus::Draft, IntakeStatus::Returned], true),
            'return_remark' => $intake->status === IntakeStatus::Returned ? $this->latestReturnRemark($intake) : null,
            'history' => $this->history($intake),
            'documents' => ReportDocument::options($intake),
        ];
    }

    /**
     * @return list<array{
     *     id: string,
     *     from_status: string|null,
     *     to_status: string,
     *     actor: string,
     *     remark: string|null,
     *     created_at: string
     * }>
     */
    private function history(Intake $intake): array
    {
        $timezone = (string) config('intakes.timezone', 'Asia/Manila');
        $rows = [];

        foreach ($intake->statusHistories()->with('changedBy')->orderBy('id')->get() as $entry) {
            $rows[] = [
                'id' => $entry->id,
                'from_status' => $entry->from_status?->label(),
                'to_status' => $entry->to_status->label(),
                'actor' => $entry->changedBy->name,
                'remark' => $entry->remark,
                'created_at' => $entry->created_at?->timezone($timezone)->format('M j, Y g:i A') ?? '',
            ];
        }

        return $rows;
    }

    private function latestReturnRemark(Intake $intake): ?string
    {
        $remark = $intake->statusHistories()
            ->where('to_status', IntakeStatus::Returned->value)
            ->latest('id')
            ->value('remark');

        return is_string($remark) && $remark !== '' ? $remark : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function clientMatches(string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < 2) {
            return [];
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $matches = Client::query()
            ->with('barangay.municipality')
            ->where(function ($query) use ($like): void {
                $query->where('last_name', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('middle_name', 'like', $like);
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(8)
            ->get()
            ->map(fn (Client $client): array => $this->clientMatch($client))
            ->all();

        return array_values($matches);
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(Intake $intake): array
    {
        $remark = null;

        if ($intake->status === IntakeStatus::Returned) {
            $latest = $intake->statusHistories()
                ->where('to_status', IntakeStatus::Returned->value)
                ->latest('id')
                ->value('remark');
            $remark = is_string($latest) ? $latest : null;
        }

        return [
            'id' => $intake->id,
            'status' => $intake->status->label(),
            'saved_at' => $intake->updated_at?->timezone((string) config('intakes.timezone', 'Asia/Manila'))->format('g:i A'),
            'return_remark' => $remark,
            'control_number' => $intake->control_number,
            'assessment' => $this->savedAssessment($intake),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function form(Intake $intake): array
    {
        $client = $intake->client;
        $beneficiary = $intake->beneficiary;
        $form = $this->blankForm();
        $form['client_id'] = $client->id;
        $form['client_last_name'] = $client->last_name;
        $form['client_first_name'] = $client->first_name;
        $form['client_middle_name'] = $client->middle_name ?? '';
        $form['client_suffix'] = $client->suffix ?? '';
        $form['client_birthdate'] = $client->birthdate?->toDateString() ?? '';
        $form['client_gender'] = $client->gender;
        $form['client_civil_status'] = $client->civil_status;
        $form['client_contact_number'] = $client->contact_number ?? '';
        $form['client_municipality_id'] = $client->barangay->municipality_id;
        $form['client_barangay_id'] = $client->barangay_id;
        $form['client_street'] = $client->street ?? '';
        $form['client_occupation'] = $client->occupation ?? '';
        $form['client_earning'] = $client->earning ?? '';
        $form['client_is_beneficiary'] = $beneficiary === null;
        $form['client_relationship'] = $beneficiary === null ? '' : $beneficiary->relationship;

        if ($beneficiary instanceof Beneficiary) {
            $form['beneficiary_last_name'] = $beneficiary->last_name;
            $form['beneficiary_first_name'] = $beneficiary->first_name;
            $form['beneficiary_middle_name'] = $beneficiary->middle_name ?? '';
            $form['beneficiary_suffix'] = $beneficiary->suffix ?? '';
            $form['beneficiary_birthdate'] = $beneficiary->birthdate?->toDateString() ?? '';
            $form['beneficiary_gender'] = $beneficiary->gender;
            $form['beneficiary_civil_status'] = $beneficiary->civil_status;
            $form['beneficiary_contact_number'] = $beneficiary->contact_number ?? '';
            $form['beneficiary_municipality_id'] = $beneficiary->barangay->municipality_id;
            $form['beneficiary_barangay_id'] = $beneficiary->barangay_id;
            $form['beneficiary_street'] = $beneficiary->street ?? '';
            $form['beneficiary_occupation'] = $beneficiary->occupation ?? '';
            $form['beneficiary_earnings'] = $beneficiary->beneficiary_earnings ?? '';
            $form['beneficiary_same_address'] = $beneficiary->barangay_id === $client->barangay_id
                && ($beneficiary->street ?? '') === ($client->street ?? '');
        }

        $form['family'] = $intake->familyMembers->map(fn (FamilyMember $member): array => [
            'name' => $member->name,
            'gender' => $member->gender ?? '',
            'civil_status' => $member->civil_status ?? '',
            'relationship' => $member->relationship ?? '',
            'education' => $member->education ?? '',
            'occupation' => $member->occupation ?? '',
            'income' => $member->income ?? '',
        ])->all();
        $form['sub_category'] = $this->stringList($intake->sub_category);
        $form['disability'] = $intake->disability ?? '';
        $form['assistance_id'] = $intake->assistance_id ?? '';
        $form['payee_id'] = $intake->payee_id ?? '';
        $form['fund_source_id'] = $intake->fund_source_id ?? '';
        $form['reviewed_by'] = $intake->reviewed_by ?? '';
        $form['assistance_amount'] = $intake->assistance_amount ?? '';
        $form['details'] = $this->detailForm(is_array($intake->details) ? $intake->details : []);
        $form['intake_type'] = $intake->intake_type === null ? '' : $intake->intake_type->value;
        $form['intake_source'] = $intake->intake_source === null ? '' : $intake->intake_source->value;
        $form['material_assistance'] = $intake->material_assistance ?? '';
        $form['psychosocial_support'] = $intake->psychosocial_support ?? '';
        $form['referral'] = $intake->referral ?? '';
        $form['intake_record'] = $this->stringList($intake->intake_record);

        return $form;
    }

    /**
     * @return array<string, mixed>
     */
    private function blankForm(): array
    {
        return [
            'client_id' => null,
            'client_last_name' => '',
            'client_first_name' => '',
            'client_middle_name' => '',
            'client_suffix' => '',
            'client_birthdate' => '',
            'client_gender' => '',
            'client_civil_status' => '',
            'client_contact_number' => '',
            'client_municipality_id' => '',
            'client_barangay_id' => '',
            'client_street' => '',
            'client_occupation' => '',
            'client_earning' => '',
            'client_is_beneficiary' => true,
            'client_relationship' => '',
            'beneficiary_last_name' => '',
            'beneficiary_first_name' => '',
            'beneficiary_middle_name' => '',
            'beneficiary_suffix' => '',
            'beneficiary_birthdate' => '',
            'beneficiary_gender' => '',
            'beneficiary_civil_status' => '',
            'beneficiary_contact_number' => '',
            'beneficiary_municipality_id' => '',
            'beneficiary_barangay_id' => '',
            'beneficiary_street' => '',
            'beneficiary_occupation' => '',
            'beneficiary_earnings' => '',
            'beneficiary_same_address' => false,
            'family' => [],
            'sub_category' => [],
            'disability' => '',
            'assistance_id' => '',
            'payee_id' => '',
            'fund_source_id' => '',
            'reviewed_by' => '',
            'assistance_amount' => '',
            'details' => $this->detailForm([]),
            'intake_type' => '',
            'intake_source' => '',
            'material_assistance' => '',
            'psychosocial_support' => '',
            'referral' => '',
            'intake_record' => [],
            'privacy_consent' => false,
            'information_confirmed' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $stored
     * @return array<string, string>
     */
    private function detailForm(array $stored): array
    {
        $details = [];

        foreach (array_keys(IntakeCatalog::DETAIL_LABELS) as $key) {
            $value = $stored[$key] ?? '';
            $details[$key] = is_scalar($value) ? (string) $value : '';
        }

        return $details;
    }

    /**
     * @return array<string, mixed>
     */
    private function lookups(?Intake $intake): array
    {
        $municipalityIds = [];
        $barangayIds = [];

        if ($intake?->client?->barangay instanceof Barangay) {
            $municipalityIds[] = $intake->client->barangay->municipality_id;
            $barangayIds[] = $intake->client->barangay_id;
        }

        if ($intake?->beneficiary?->barangay instanceof Barangay) {
            $municipalityIds[] = $intake->beneficiary->barangay->municipality_id;
            $barangayIds[] = $intake->beneficiary->barangay_id;
        }

        $municipalities = Municipality::query()
            ->where(function ($query) use ($municipalityIds): void {
                $query->where('is_active', true);

                if ($municipalityIds !== []) {
                    $query->orWhereIn('id', $municipalityIds);
                }
            })
            ->orderBy('name')
            ->with(['barangays' => function ($query) use ($barangayIds): void {
                $query->where(function ($query) use ($barangayIds): void {
                    $query->where('is_active', true);

                    if ($barangayIds !== []) {
                        $query->orWhereIn('id', $barangayIds);
                    }
                })->orderBy('name');
            }])
            ->get()
            ->map(fn (Municipality $municipality): array => [
                'id' => $municipality->id,
                'name' => $municipality->name,
                'barangays' => $municipality->barangays->map(fn (Barangay $barangay): array => [
                    'id' => $barangay->id,
                    'name' => $barangay->name,
                ])->values()->all(),
            ])
            ->all();

        return [
            'municipalities' => $municipalities,
            'assistances' => $this->activeAssistances($intake?->assistance_id),
            'fundSources' => $this->activeFundSources($intake?->fund_source_id),
            'payees' => $this->activePayees($intake?->payee_id),
            'reviewers' => $this->reviewers(),
            'intakeTypes' => array_map(
                fn (IntakeType $type): array => ['value' => $type->value, 'label' => $type->label()],
                IntakeType::cases(),
            ),
            'intakeSources' => array_map(
                fn (IntakeSource $source): array => ['value' => $source->value, 'label' => $source->label()],
                IntakeSource::cases(),
            ),
            'options' => IntakeCatalog::options(),
        ];
    }

    /**
     * @return list<array{id: string, name: string, description: string|null}>
     */
    private function activeAssistances(?string $currentId): array
    {
        $rows = Assistance::query()
            ->where(function ($query) use ($currentId): void {
                $query->where('is_active', true);

                if ($currentId !== null) {
                    $query->orWhere('id', $currentId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'description'])
            ->map(fn (Assistance $assistance): array => [
                'id' => $assistance->id,
                'name' => $assistance->name,
                'description' => $assistance->description,
            ])
            ->all();

        return array_values($rows);
    }

    /**
     * @return list<array{id: string, title: string, code: string}>
     */
    private function activeFundSources(?string $currentId): array
    {
        $rows = FundSource::query()
            ->where(function ($query) use ($currentId): void {
                $query->where('is_active', true);

                if ($currentId !== null) {
                    $query->orWhere('id', $currentId);
                }
            })
            ->orderBy('title')
            ->get(['id', 'title', 'code'])
            ->map(fn (FundSource $source): array => [
                'id' => $source->id,
                'title' => $source->title,
                'code' => $source->code,
            ])
            ->all();

        return array_values($rows);
    }

    /**
     * @return list<array{id: string, name: string, payee_type: string|null}>
     */
    private function activePayees(?string $currentId): array
    {
        $rows = Payee::query()
            ->where(function ($query) use ($currentId): void {
                $query->where('is_active', true);

                if ($currentId !== null) {
                    $query->orWhere('id', $currentId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'payee_type'])
            ->map(fn (Payee $payee): array => [
                'id' => $payee->id,
                'name' => $payee->name,
                'payee_type' => $payee->payee_type,
            ])
            ->all();

        return array_values($rows);
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function reviewers(): array
    {
        $rows = User::query()
            ->whereNull('deactivated_at')
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user): bool => $user->can('intakes.approve'))
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
            ])
            ->all();

        return array_values($rows);
    }

    /**
     * @return array<string, mixed>
     */
    private function clientMatch(Client $client): array
    {
        return [
            'id' => $client->id,
            'last_name' => $client->last_name,
            'first_name' => $client->first_name,
            'middle_name' => $client->middle_name ?? '',
            'suffix' => $client->suffix ?? '',
            'birthdate' => $client->birthdate?->toDateString() ?? '',
            'gender' => $client->gender,
            'civil_status' => $client->civil_status,
            'contact_number' => $client->contact_number ?? '',
            'municipality_id' => $client->barangay->municipality_id,
            'barangay_id' => $client->barangay_id,
            'municipality_name' => $client->barangay->municipality->name,
            'barangay_name' => $client->barangay->name,
            'street' => $client->street ?? '',
            'occupation' => $client->occupation ?? '',
            'earning' => $client->earning ?? '',
            'label' => $this->personName(
                $client->first_name,
                $client->middle_name,
                $client->last_name,
                $client->suffix,
            ),
        ];
    }

    private function savedAssessment(Intake $intake): string
    {
        if ($intake->assistance_id === null) {
            return '';
        }

        $intake->loadMissing(['client', 'beneficiary', 'assistance', 'payee']);

        if ($intake->assistance === null || $intake->client === null) {
            return '';
        }

        return $this->assessment->forIntake($intake);
    }

    private function step(Request $request): string
    {
        $step = $request->string('step')->toString();

        return in_array($step, IntakeCatalog::STEPS, true) ? $step : 'client';
    }

    private function personName(string $first, ?string $middle, string $last, ?string $suffix): string
    {
        $middleInitial = is_string($middle) && $middle !== ''
            ? ' '.mb_substr($middle, 0, 1).'.'
            : '';
        $suffixText = is_string($suffix) && $suffix !== '' ? ' '.$suffix : '';

        return trim($first.$middleInitial.' '.$last.$suffixText);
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
            if (is_string($item) && $item !== '') {
                $items[] = $item;
            }
        }

        return $items;
    }
}
