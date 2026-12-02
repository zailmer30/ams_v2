<?php

namespace App\Services\Intakes;

use App\Enums\IntakeSource;
use App\Enums\IntakeStatus;
use App\Enums\IntakeType;
use App\Models\Assistance;
use App\Models\Beneficiary;
use App\Models\Client;
use App\Models\Intake;
use App\Models\Payee;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\IntakeCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Persists a draft or returned intake. Does not change status or assign a
 * control number — that stays in IntakeStatusService::submit.
 *
 * Contact numbers and birthdates are encrypted by the model casts. They are
 * left out of the audit snapshot on purpose. Names stay plain.
 */
class IntakeWriter
{
    public function __construct(private AuditLogger $audit) {}

    public function create(User $actor, IntakePayload $payload): Intake
    {
        return DB::transaction(function () use ($actor, $payload): Intake {
            $client = $this->saveClient($payload, null);
            $beneficiary = $this->saveBeneficiary($payload, null, null);
            $intake = new Intake;
            $intake->status = IntakeStatus::Draft;
            $intake->processed_by = $actor->id;
            $this->fill($intake, $payload, $client, $beneficiary);
            $intake->save();
            $this->syncFamily($intake, $payload);
            $this->audit->log('intake.created', $intake, null, $this->snapshot($intake), $actor);

            return $intake->refresh();
        });
    }

    public function update(Intake $intake, User $actor, IntakePayload $payload): Intake
    {
        return DB::transaction(function () use ($intake, $actor, $payload): Intake {
            $before = $this->snapshot($intake);
            $intake->loadMissing(['client', 'beneficiary']);
            $client = $this->saveClient($payload, $intake->client);
            $beneficiary = $this->saveBeneficiary($payload, $intake->beneficiary, $intake->id);
            $this->fill($intake, $payload, $client, $beneficiary);
            $intake->save();
            $this->syncFamily($intake, $payload);
            $this->audit->log('intake.updated', $intake, $before, $this->snapshot($intake), $actor);

            return $intake->refresh();
        });
    }

    private function saveClient(IntakePayload $payload, ?Client $current): Client
    {
        $client = $current;

        // A returning client is the same person row, so later intakes stay linked.
        if ($payload->clientId !== null) {
            $selected = Client::query()->find($payload->clientId);

            if (! $selected instanceof Client) {
                throw ValidationException::withMessages([
                    'client_id' => 'That client could not be found.',
                ]);
            }

            $client = $selected;
        }

        $client ??= new Client;
        $client->fill([
            'last_name' => $payload->clientLastName,
            'first_name' => $payload->clientFirstName,
            'middle_name' => $payload->clientMiddleName,
            'suffix' => $payload->clientSuffix,
            'barangay_id' => $payload->clientBarangayId,
            'street' => $payload->clientStreet,
            'contact_number' => $payload->clientContactNumber,
            'birthdate' => $payload->clientBirthdate,
            'civil_status' => $payload->clientCivilStatus,
            'gender' => $payload->clientGender,
            'occupation' => $payload->clientOccupation,
            'earning' => $payload->clientEarning,
        ]);
        $client->save();

        return $client;
    }

    private function saveBeneficiary(IntakePayload $payload, ?Beneficiary $current, ?string $intakeId): ?Beneficiary
    {
        if ($payload->clientIsBeneficiary) {
            if ($current instanceof Beneficiary && ! $this->beneficiaryIsShared($current, $intakeId)) {
                $current->delete();
            }

            return null;
        }

        $beneficiary = $current ?? new Beneficiary;
        $beneficiary->fill([
            'last_name' => $payload->beneficiaryLastName ?? '',
            'first_name' => $payload->beneficiaryFirstName ?? '',
            'middle_name' => $payload->beneficiaryMiddleName,
            'suffix' => $payload->beneficiarySuffix,
            'barangay_id' => $payload->beneficiaryBarangayId ?? $payload->clientBarangayId,
            'street' => $payload->beneficiaryStreet,
            'contact_number' => $payload->beneficiaryContactNumber,
            'birthdate' => $payload->beneficiaryBirthdate,
            'civil_status' => $payload->beneficiaryCivilStatus ?? '',
            'gender' => $payload->beneficiaryGender ?? '',
            'occupation' => $payload->beneficiaryOccupation,
            'relationship' => $payload->clientRelationship ?? '',
            'beneficiary_earnings' => $payload->beneficiaryEarnings,
        ]);
        $beneficiary->save();

        return $beneficiary;
    }

    private function beneficiaryIsShared(Beneficiary $beneficiary, ?string $intakeId): bool
    {
        $query = $beneficiary->intakes();

        if ($intakeId !== null) {
            $query->whereKeyNot($intakeId);
        }

        return $query->exists();
    }

    private function fill(Intake $intake, IntakePayload $payload, Client $client, ?Beneficiary $beneficiary): void
    {
        $description = $this->description($payload->assistanceId);
        $payeeId = $payload->payeeId;

        if (is_string($description) && ! in_array($description, Payee::TYPES, true)) {
            $payeeId = null;
        }

        $intake->client_id = $client->id;
        $intake->beneficiary_id = $beneficiary?->id;
        $intake->barangay_id = $beneficiary === null ? $client->barangay_id : $beneficiary->barangay_id;
        $intake->assistance_id = $payload->assistanceId;
        $intake->fund_source_id = $payload->fundSourceId;
        $intake->payee_id = $payeeId;
        $intake->assistance_amount = $payload->assistanceAmount;
        $intake->material_assistance = $payload->materialAssistance;
        $intake->psychosocial_support = $payload->psychosocialSupport;
        $intake->referral = $payload->referral;
        $intake->disability = $payload->disability;
        $intake->sub_category = $payload->subCategory === [] ? null : $payload->subCategory;
        $intake->intake_record = $payload->intakeRecord === [] ? null : $payload->intakeRecord;
        $intake->details = $this->details($payload, $description, $payeeId);
        $intake->intake_type = $payload->intakeType === null ? null : IntakeType::from($payload->intakeType);
        $intake->intake_source = $payload->intakeSource === null ? null : IntakeSource::from($payload->intakeSource);
        $intake->reviewed_by = $payload->reviewedBy;
    }

    /**
     * @return array<string, string>|null
     */
    private function details(IntakePayload $payload, ?string $description, ?string $payeeId): ?array
    {
        $allowed = is_string($description) && isset(IntakeCatalog::DETAIL_FIELDS[$description])
            ? IntakeCatalog::DETAIL_FIELDS[$description]
            : array_keys(IntakeCatalog::DETAIL_LABELS);

        $details = [];

        foreach ($allowed as $key) {
            if (! isset($payload->details[$key]) || $payload->details[$key] === '') {
                continue;
            }

            $details[$key] = $payload->details[$key];
        }

        if ($payeeId !== null && ($description === null || in_array($description, Payee::TYPES, true))) {
            $details['payee'] = (string) $payeeId;
        }

        return $details === [] ? null : $details;
    }

    private function description(?string $assistanceId): ?string
    {
        if ($assistanceId === null) {
            return null;
        }

        $description = Assistance::query()->whereKey($assistanceId)->value('description');

        return is_string($description) ? $description : null;
    }

    private function syncFamily(Intake $intake, IntakePayload $payload): void
    {
        $intake->familyMembers()->delete();

        foreach ($payload->family as $row) {
            $intake->familyMembers()->create($row);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Intake $intake): array
    {
        return [
            'status' => $intake->status->value,
            'client_id' => $intake->client_id,
            'beneficiary_id' => $intake->beneficiary_id,
            'assistance_id' => $intake->assistance_id,
            'fund_source_id' => $intake->fund_source_id,
            'payee_id' => $intake->payee_id,
            'barangay_id' => $intake->barangay_id,
            'intake_type' => $intake->intake_type instanceof IntakeType ? $intake->intake_type->value : $intake->intake_type,
            'intake_source' => $intake->intake_source instanceof IntakeSource ? $intake->intake_source->value : $intake->intake_source,
            'assistance_amount' => $intake->assistance_amount,
            'family_count' => $intake->familyMembers()->count(),
        ];
    }
}
