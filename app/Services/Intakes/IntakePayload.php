<?php

namespace App\Services\Intakes;

use InvalidArgumentException;

/**
 * Validated intake form, already normalized by IntakeFormRequest.
 */
final class IntakePayload
{
    /**
     * @param  list<array{name: string, gender: string|null, civil_status: string|null, relationship: string|null, education: string|null, occupation: string|null, income: string|null}>  $family
     * @param  list<string>  $subCategory
     * @param  array<string, string>  $details
     * @param  list<string>  $intakeRecord
     */
    public function __construct(
        public ?int $clientId,
        public string $clientLastName,
        public string $clientFirstName,
        public ?string $clientMiddleName,
        public ?string $clientSuffix,
        public ?string $clientBirthdate,
        public string $clientGender,
        public string $clientCivilStatus,
        public ?string $clientContactNumber,
        public int $clientBarangayId,
        public ?string $clientStreet,
        public ?string $clientOccupation,
        public ?string $clientEarning,
        public bool $clientIsBeneficiary,
        public ?string $clientRelationship,
        public ?string $beneficiaryLastName,
        public ?string $beneficiaryFirstName,
        public ?string $beneficiaryMiddleName,
        public ?string $beneficiarySuffix,
        public ?string $beneficiaryBirthdate,
        public ?string $beneficiaryGender,
        public ?string $beneficiaryCivilStatus,
        public ?string $beneficiaryContactNumber,
        public ?int $beneficiaryBarangayId,
        public ?string $beneficiaryStreet,
        public ?string $beneficiaryOccupation,
        public ?string $beneficiaryEarnings,
        public array $family,
        public array $subCategory,
        public ?string $disability,
        public ?int $assistanceId,
        public ?int $payeeId,
        public ?int $fundSourceId,
        public ?int $reviewedBy,
        public ?string $assistanceAmount,
        public array $details,
        public ?string $intakeType,
        public ?string $intakeSource,
        public ?string $materialAssistance,
        public ?string $psychosocialSupport,
        public ?string $referral,
        public array $intakeRecord,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromValidated(array $data): self
    {
        $barangayId = self::int($data['client_barangay_id'] ?? null);

        if ($barangayId === null) {
            throw new InvalidArgumentException('Client barangay is required.');
        }

        $isBeneficiary = (bool) ($data['client_is_beneficiary'] ?? true);

        return new self(
            clientId: self::int($data['client_id'] ?? null),
            clientLastName: self::requiredString($data['client_last_name'] ?? null, 'client_last_name'),
            clientFirstName: self::requiredString($data['client_first_name'] ?? null, 'client_first_name'),
            clientMiddleName: self::str($data['client_middle_name'] ?? null),
            clientSuffix: self::str($data['client_suffix'] ?? null),
            clientBirthdate: self::str($data['client_birthdate'] ?? null),
            clientGender: self::requiredString($data['client_gender'] ?? null, 'client_gender'),
            clientCivilStatus: self::requiredString($data['client_civil_status'] ?? null, 'client_civil_status'),
            clientContactNumber: self::str($data['client_contact_number'] ?? null),
            clientBarangayId: $barangayId,
            clientStreet: self::str($data['client_street'] ?? null),
            clientOccupation: self::str($data['client_occupation'] ?? null),
            clientEarning: self::decimal($data['client_earning'] ?? null),
            clientIsBeneficiary: $isBeneficiary,
            clientRelationship: $isBeneficiary ? null : self::str($data['client_relationship'] ?? null),
            beneficiaryLastName: $isBeneficiary ? null : self::str($data['beneficiary_last_name'] ?? null),
            beneficiaryFirstName: $isBeneficiary ? null : self::str($data['beneficiary_first_name'] ?? null),
            beneficiaryMiddleName: $isBeneficiary ? null : self::str($data['beneficiary_middle_name'] ?? null),
            beneficiarySuffix: $isBeneficiary ? null : self::str($data['beneficiary_suffix'] ?? null),
            beneficiaryBirthdate: $isBeneficiary ? null : self::str($data['beneficiary_birthdate'] ?? null),
            beneficiaryGender: $isBeneficiary ? null : self::str($data['beneficiary_gender'] ?? null),
            beneficiaryCivilStatus: $isBeneficiary ? null : self::str($data['beneficiary_civil_status'] ?? null),
            beneficiaryContactNumber: $isBeneficiary ? null : self::str($data['beneficiary_contact_number'] ?? null),
            beneficiaryBarangayId: $isBeneficiary ? null : self::int($data['beneficiary_barangay_id'] ?? null),
            beneficiaryStreet: $isBeneficiary ? null : self::str($data['beneficiary_street'] ?? null),
            beneficiaryOccupation: $isBeneficiary ? null : self::str($data['beneficiary_occupation'] ?? null),
            beneficiaryEarnings: $isBeneficiary ? null : self::decimal($data['beneficiary_earnings'] ?? null),
            family: self::family($data['family'] ?? []),
            subCategory: self::strings($data['sub_category'] ?? []),
            disability: self::str($data['disability'] ?? null),
            assistanceId: self::int($data['assistance_id'] ?? null),
            payeeId: self::int($data['payee_id'] ?? null),
            fundSourceId: self::int($data['fund_source_id'] ?? null),
            reviewedBy: self::int($data['reviewed_by'] ?? null),
            assistanceAmount: self::decimal($data['assistance_amount'] ?? null),
            details: self::details($data['details'] ?? []),
            intakeType: self::str($data['intake_type'] ?? null),
            intakeSource: self::str($data['intake_source'] ?? null),
            materialAssistance: self::str($data['material_assistance'] ?? null),
            psychosocialSupport: self::str($data['psychosocial_support'] ?? null),
            referral: self::str($data['referral'] ?? null),
            intakeRecord: self::strings($data['intake_record'] ?? []),
        );
    }

    private static function requiredString(mixed $value, string $key): string
    {
        $string = self::str($value);

        if ($string === null) {
            throw new InvalidArgumentException("Missing {$key}.");
        }

        return $string;
    }

    private static function str(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function int(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && ctype_digit($value)) {
            $int = (int) $value;

            return $int > 0 ? $int : null;
        }

        return null;
    }

    private static function decimal(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $strings = [];

        foreach ($value as $item) {
            if (is_string($item) && $item !== '') {
                $strings[] = $item;
            }
        }

        return $strings;
    }

    /**
     * @return list<array{name: string, gender: string|null, civil_status: string|null, relationship: string|null, education: string|null, occupation: string|null, income: string|null}>
     */
    private static function family(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $rows = [];

        foreach ($value as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = self::str($row['name'] ?? null);

            if ($name === null) {
                continue;
            }

            $rows[] = [
                'name' => $name,
                'gender' => self::str($row['gender'] ?? null),
                'civil_status' => self::str($row['civil_status'] ?? null),
                'relationship' => self::str($row['relationship'] ?? null),
                'education' => self::str($row['education'] ?? null),
                'occupation' => self::str($row['occupation'] ?? null),
                'income' => self::decimal($row['income'] ?? null),
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    private static function details(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $details = [];

        foreach ($value as $key => $item) {
            if (! is_string($key) || $item === null || $item === '') {
                continue;
            }

            if (! is_scalar($item)) {
                continue;
            }

            $details[$key] = $key === 'bill'
                ? (self::decimal($item) ?? '')
                : trim((string) $item);
        }

        return array_filter($details, fn (string $item): bool => $item !== '');
    }
}
