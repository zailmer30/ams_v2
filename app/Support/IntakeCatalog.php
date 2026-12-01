<?php

namespace App\Support;

/**
 * Option lists shared by the intake form, validation, and the wizard props.
 * Keys match the old AMS values in docs/qa/PARITY_REFERENCE.md.
 */
final class IntakeCatalog
{
    /**
     * @var list<string>
     */
    public const SUFFIXES = ['Jr.', 'Sr.', 'I', 'II', 'III', 'IV'];

    /**
     * @var array<string, string>
     */
    public const GENDERS = [
        'male' => 'Male',
        'female' => 'Female',
    ];

    /**
     * @var array<string, string>
     */
    public const CIVIL_STATUSES = [
        'single' => 'Single',
        'married' => 'Married',
        'widowed' => 'Widowed',
        'divorced' => 'Divorced',
        'separated' => 'Separated',
    ];

    /**
     * @var array<string, string>
     */
    public const RELATIONSHIPS = [
        'spouse' => 'Spouse',
        'child' => 'Child',
        'sibling' => 'Sibling',
        'parent' => 'Parent',
        'friend' => 'Friend',
        'relative' => 'Relative',
        'cousin' => 'Cousin',
        'grandparent' => 'Grandparent',
        'grandchild' => 'Grandchild',
        'other' => 'Other',
    ];

    /**
     * @var array<string, string>
     */
    public const SECTORS = [
        'solo-parent' => 'Solo parent',
        'pregnant-woman' => 'Pregnant woman',
        'senior-citizen' => 'Senior citizen',
        'ccil' => 'Child at Risk / CCI-L',
        'women-in-crisis' => 'Women in crisis',
        'ips' => 'Indigenous peoples',
        'pwd' => 'Person with disability',
        'distress-ofw' => 'OFW in distress',
        'under18' => 'Under 18',
        'children-ofw' => 'Child of an OFW',
        'hact-case' => 'HACT case',
        'former-rebel' => 'Former rebel',
        'vawc' => 'VAWC',
        '4p\'s' => "4P's",
        'gidas-area' => 'GIDAS area',
    ];

    /**
     * @var array<string, string>
     */
    public const DISABILITIES = [
        'speech' => 'Speech',
        'learning' => 'Learning',
        'psychosocial' => 'Psychosocial',
        'deaf' => 'Deaf',
        'cancer' => 'Cancer',
        'mental' => 'Mental',
        'visual' => 'Visual',
        'intellectual' => 'Intellectual',
        'physical' => 'Physical',
        'rare' => 'Rare disease',
        'others' => 'Others',
    ];

    /**
     * @var array<string, string>
     */
    public const DOCUMENTS = [
        'sheet' => 'General Intake Sheet',
        'justification' => 'Justification',
        'valid_id' => 'Valid ID',
        'medical_abstract' => 'Medical Abstract',
        'prescription' => 'Prescription',
        'soa' => 'Statement of Account',
        'treatment_protocol' => 'Treatment protocol',
        'quotation' => 'Quotation',
        'summary' => 'Summary',
        'lab_request' => 'Laboratory request',
        'note' => 'Note',
        'funeral_contract' => 'Funeral contract',
        'death_certificate' => 'Death certificate',
        'death_summary' => 'Death summary',
        'referral_letter' => 'Referral letter',
        'case_study' => 'Case study',
        'contract_of_employment' => 'Contract of employment',
        'certificate_of_employment' => 'Certificate of employment',
        'itr' => 'ITR',
        'others' => 'Others',
    ];

    /**
     * @var array<string, string>
     */
    public const MATERIALS = [
        'food_pack' => 'Food pack',
        'other_food' => 'Other food',
        'hygiene_kit' => 'Hygiene kit',
        'assistive_device' => 'Assistive device',
        'rice' => 'Rice',
    ];

    /**
     * @var array<string, string>
     */
    public const PSYCHOSOCIAL = [
        'first_aid' => 'Psychosocial First Aid',
        'counseling' => 'Counseling',
    ];

    /**
     * @var array<string, string>
     */
    public const EDUCATION = [
        'no formal education' => 'No formal education',
        'elementary' => 'Elementary',
        'high school' => 'High school',
        'vocational' => 'Vocational',
        'college' => 'College',
        'graduate studies' => 'Graduate studies',
    ];

    /**
     * Assistance description token => details keys that the old form showed.
     *
     * @var array<string, list<string>>
     */
    public const DETAIL_FIELDS = [
        'hospital' => ['illness', 'bill', 'date', 'to'],
        'medicine' => ['illness'],
        'laboratories' => ['illness', 'procedure'],
        'dialysis' => ['illness'],
        'burial' => ['bill', 'date', 'deceased', 'reason'],
        'fire' => ['date', 'items'],
        'disaster' => ['date', 'cause', 'time'],
    ];

    /**
     * @var array<string, string>
     */
    public const DETAIL_LABELS = [
        'illness' => 'Illness / diagnosis',
        'bill' => 'Total bill amount',
        'procedure' => 'Procedure',
        'date' => 'Date',
        'to' => 'To',
        'items' => 'Damaged or lost items',
        'deceased' => 'Name of the deceased',
        'reason' => 'Cause of death',
        'cause' => 'Cause',
        'time' => 'Time',
    ];

    public const PROVINCE = 'Davao del Sur';

    /**
     * @var list<string>
     */
    public const STEPS = ['client', 'beneficiary', 'family', 'sector', 'intake', 'review'];

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'province' => self::PROVINCE,
            'suffixes' => self::SUFFIXES,
            'genders' => self::pairs(self::GENDERS),
            'civilStatuses' => self::pairs(self::CIVIL_STATUSES),
            'relationships' => self::pairs(self::RELATIONSHIPS),
            'sectors' => self::pairs(self::SECTORS),
            'disabilities' => self::pairs(self::DISABILITIES),
            'documents' => self::pairs(self::DOCUMENTS),
            'materials' => self::pairs(self::MATERIALS),
            'psychosocial' => self::pairs(self::PSYCHOSOCIAL),
            'education' => self::pairs(self::EDUCATION),
            'detailFields' => self::DETAIL_FIELDS,
            'detailLabels' => self::DETAIL_LABELS,
        ];
    }

    /**
     * @param  array<string, string>  $map
     * @return list<array{value: string, label: string}>
     */
    public static function pairs(array $map): array
    {
        $pairs = [];

        foreach ($map as $value => $label) {
            $pairs[] = ['value' => $value, 'label' => $label];
        }

        return $pairs;
    }

    /**
     * @return list<string>
     */
    public static function detailRule(string $key): array
    {
        return match ($key) {
            'bill' => ['numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'date', 'to' => ['date_format:Y-m-d'],
            'time' => ['date_format:H:i'],
            default => ['string', 'max:2000'],
        };
    }
}
