export const MOBILE_ERROR = 'Enter all 10 digits after +63, e.g. 917 123 4567.';

export const WIZARD_STEPS = [
    { id: 'client', label: 'Client', description: 'Personal details' },
    {
        id: 'beneficiary',
        label: 'Beneficiary',
        description: 'Who receives aid',
    },
    { id: 'family', label: 'Family', description: 'Household members' },
    {
        id: 'sector',
        label: 'Sector & Assistance',
        description: 'Category, aid, amount',
    },
    {
        id: 'intake',
        label: 'Intake info',
        description: 'Type, source, records',
    },
    { id: 'review', label: 'Review', description: 'Check and submit' },
] as const;

export type WizardStepId = (typeof WIZARD_STEPS)[number]['id'];

export type Option = { value: string; label: string };

export type FamilyRow = {
    name: string;
    gender: string;
    civil_status: string;
    relationship: string;
    education: string;
    occupation: string;
    income: string;
};

export type DetailKey =
    | 'illness'
    | 'bill'
    | 'procedure'
    | 'date'
    | 'to'
    | 'items'
    | 'deceased'
    | 'reason'
    | 'cause'
    | 'time';

export type IntakeForm = {
    client_id: number | null;
    client_last_name: string;
    client_first_name: string;
    client_middle_name: string;
    client_suffix: string;
    client_birthdate: string;
    client_gender: string;
    client_civil_status: string;
    client_contact_number: string;
    client_municipality_id: number | '';
    client_barangay_id: number | '';
    client_street: string;
    client_occupation: string;
    client_earning: string;
    client_is_beneficiary: boolean;
    client_relationship: string;
    beneficiary_last_name: string;
    beneficiary_first_name: string;
    beneficiary_middle_name: string;
    beneficiary_suffix: string;
    beneficiary_birthdate: string;
    beneficiary_gender: string;
    beneficiary_civil_status: string;
    beneficiary_contact_number: string;
    beneficiary_municipality_id: number | '';
    beneficiary_barangay_id: number | '';
    beneficiary_street: string;
    beneficiary_occupation: string;
    beneficiary_earnings: string;
    beneficiary_same_address: boolean;
    family: FamilyRow[];
    sub_category: string[];
    disability: string;
    assistance_id: number | '';
    payee_id: number | '';
    fund_source_id: number | '';
    reviewed_by: number | '';
    assistance_amount: string;
    details: Record<DetailKey, string>;
    intake_type: string;
    intake_source: string;
    material_assistance: string;
    psychosocial_support: string;
    referral: string;
    intake_record: string[];
    privacy_consent: boolean;
    information_confirmed: boolean;
};

export type MunicipalityOption = {
    id: number;
    name: string;
    barangays: { id: number; name: string }[];
};

export type IntakeLookups = {
    municipalities: MunicipalityOption[];
    assistances: { id: number; name: string; description: string | null }[];
    fundSources: { id: number; title: string; code: string }[];
    payees: { id: number; name: string; payee_type: string | null }[];
    reviewers: { id: number; name: string }[];
    intakeTypes: Option[];
    intakeSources: Option[];
    options: {
        province: string;
        suffixes: string[];
        genders: Option[];
        civilStatuses: Option[];
        relationships: Option[];
        sectors: Option[];
        disabilities: Option[];
        documents: Option[];
        materials: Option[];
        psychosocial: Option[];
        education: Option[];
        detailFields: Record<string, DetailKey[]>;
        detailLabels: Record<DetailKey, string>;
    };
};

export type ClientMatch = {
    id: number;
    label: string;
    last_name: string;
    first_name: string;
    middle_name: string;
    suffix: string;
    birthdate: string;
    gender: string;
    civil_status: string;
    contact_number: string;
    municipality_id: number;
    barangay_id: number;
    municipality_name: string;
    barangay_name: string;
    street: string;
    occupation: string;
    earning: string;
};

export function emptyFamilyRow(): FamilyRow {
    return {
        name: '',
        gender: '',
        civil_status: '',
        relationship: '',
        education: '',
        occupation: '',
        income: '',
    };
}

export function mobileDigits(value: string): string {
    return value.replace(/\D/g, '').slice(0, 10);
}

export function formatMobile(value: string): string {
    const digits = mobileDigits(value);

    if (digits.length <= 3) {
        return digits;
    }

    if (digits.length <= 6) {
        return `${digits.slice(0, 3)} ${digits.slice(3)}`;
    }

    return `${digits.slice(0, 3)} ${digits.slice(3, 6)} ${digits.slice(6)}`;
}

export function stripMoney(value: string): string {
    return value.replace(/[₱,\s]|PHP/g, '').trim();
}

export function ageFrom(iso: string): number | null {
    if (!iso) {
        return null;
    }

    const born = new Date(`${iso}T00:00:00`);

    if (Number.isNaN(born.getTime())) {
        return null;
    }

    const today = new Date();
    let age = today.getFullYear() - born.getFullYear();
    const month = today.getMonth() - born.getMonth();

    if (month < 0 || (month === 0 && today.getDate() < born.getDate())) {
        age -= 1;
    }

    return age >= 0 ? age : null;
}

export function formatLongDate(iso: string): string {
    if (!iso) {
        return '—';
    }

    const date = new Date(`${iso}T00:00:00`);

    if (Number.isNaN(date.getTime())) {
        return iso;
    }

    return date.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}

export function optionLabel(options: readonly Option[], value: string): string {
    return options.find((option) => option.value === value)?.label ?? value;
}

export function personName(
    first: string,
    middle: string,
    last: string,
    suffix: string,
): string {
    const initial = middle.trim()
        ? ` ${middle.trim().charAt(0).toUpperCase()}.`
        : '';
    const suffixText = suffix.trim() ? ` ${suffix.trim()}` : '';
    const name = `${first.trim()}${initial} ${last.trim()}${suffixText}`.trim();

    return name === '' ? 'Unnamed client' : name;
}

export function initials(first: string, last: string): string {
    const letters =
        `${first.trim().charAt(0)}${last.trim().charAt(0)}`.toUpperCase();

    return letters === '' ? '—' : letters;
}

export function barangaysFor(
    municipalities: readonly MunicipalityOption[],
    municipalityId: number | '',
): { id: number; name: string }[] {
    if (municipalityId === '') {
        return [];
    }

    return (
        municipalities.find(
            (municipality) => municipality.id === municipalityId,
        )?.barangays ?? []
    );
}

export function placeName(
    municipalities: readonly MunicipalityOption[],
    municipalityId: number | '',
    barangayId: number | '',
): string {
    const municipality = municipalities.find(
        (item) => item.id === municipalityId,
    );
    const barangay = municipality?.barangays.find(
        (item) => item.id === barangayId,
    );

    return [barangay?.name, municipality?.name].filter(Boolean).join(', ');
}

const SECTOR_FIELDS = [
    'sub_category',
    'disability',
    'assistance_id',
    'payee_id',
    'fund_source_id',
    'reviewed_by',
    'assistance_amount',
    'details',
];

const INTAKE_FIELDS = [
    'intake_type',
    'intake_source',
    'material_assistance',
    'psychosocial_support',
    'referral',
    'intake_record',
];

export function stepForError(key: string): number {
    if (key.startsWith('beneficiary_')) {
        return 1;
    }

    if (key === 'family' || key.startsWith('family.')) {
        return 2;
    }

    if (
        key === 'details' ||
        key.startsWith('details.') ||
        SECTOR_FIELDS.some(
            (field) => key === field || key.startsWith(`${field}.`),
        )
    ) {
        return 3;
    }

    if (
        INTAKE_FIELDS.some(
            (field) => key === field || key.startsWith(`${field}.`),
        )
    ) {
        return 4;
    }

    if (key === 'privacy_consent' || key === 'information_confirmed') {
        return 5;
    }

    return 0;
}

export function earliestStep(keys: readonly string[]): number {
    if (keys.length === 0) {
        return 0;
    }

    return Math.min(...keys.map(stepForError));
}

export function validateClientStep(data: IntakeForm): Record<string, string> {
    const errors: Record<string, string> = {};

    if (!data.client_last_name.trim()) {
        errors.client_last_name = 'Last name is required.';
    }

    if (!data.client_first_name.trim()) {
        errors.client_first_name = 'First name is required.';
    }

    if (!data.client_gender) {
        errors.client_gender = 'Sex is required.';
    }

    if (!data.client_civil_status) {
        errors.client_civil_status = 'Civil status is required.';
    }

    if (!data.client_birthdate) {
        errors.client_birthdate = 'Birth date is required.';
    }

    if (mobileDigits(data.client_contact_number).length !== 10) {
        errors.client_contact_number = MOBILE_ERROR;
    }

    if (data.client_municipality_id === '') {
        errors.client_municipality_id = 'City / Municipality is required.';
    }

    if (data.client_barangay_id === '') {
        errors.client_barangay_id = 'Barangay is required.';
    }

    if (!data.client_is_beneficiary && !data.client_relationship) {
        errors.client_relationship =
            'Relationship to the beneficiary is required.';
    }

    return errors;
}

export function validateBeneficiaryStep(
    data: IntakeForm,
): Record<string, string> {
    if (data.client_is_beneficiary) {
        return {};
    }

    const errors: Record<string, string> = {};

    if (!data.beneficiary_last_name.trim()) {
        errors.beneficiary_last_name = 'Last name is required.';
    }

    if (!data.beneficiary_first_name.trim()) {
        errors.beneficiary_first_name = 'First name is required.';
    }

    if (!data.beneficiary_gender) {
        errors.beneficiary_gender = 'Sex is required.';
    }

    if (!data.beneficiary_civil_status) {
        errors.beneficiary_civil_status = 'Civil status is required.';
    }

    if (
        mobileDigits(data.beneficiary_contact_number).length > 0 &&
        mobileDigits(data.beneficiary_contact_number).length !== 10
    ) {
        errors.beneficiary_contact_number = MOBILE_ERROR;
    }

    if (!data.beneficiary_same_address) {
        if (data.beneficiary_municipality_id === '') {
            errors.beneficiary_municipality_id =
                'City / Municipality is required.';
        }

        if (data.beneficiary_barangay_id === '') {
            errors.beneficiary_barangay_id = 'Barangay is required.';
        }
    }

    return errors;
}

export function detailKeysFor(
    lookups: IntakeLookups,
    assistanceId: number | '',
): DetailKey[] {
    if (assistanceId === '') {
        return [];
    }

    const assistance = lookups.assistances.find(
        (item) => item.id === assistanceId,
    );
    const description = assistance?.description ?? '';

    return lookups.options.detailFields[description] ?? [];
}

export function showsPayee(description: string | null | undefined): boolean {
    return description === 'hospital' || description === 'burial';
}
