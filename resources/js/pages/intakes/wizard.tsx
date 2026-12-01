import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Briefcase,
    Check,
    CircleAlert,
    ClipboardList,
    Heart,
    MapPin,
    Pencil,
    Save,
    Search,
    Shield,
    User,
    Users,
} from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';
import { FlashStatus } from '@/components/flash-status';
import { FormField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { StatusBadge, type StatusName } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Wizard, WizardSection } from '@/components/wizard';
import { useCan } from '@/lib/can';
import { sharedErrors } from '@/lib/form-errors';
import {
    WIZARD_STEPS,
    ageFrom,
    barangaysFor,
    detailKeysFor,
    earliestStep,
    formatLongDate,
    formatMobile,
    initials,
    mobileDigits,
    optionLabel,
    personName,
    placeName,
    showsPayee,
    stepForError,
    stripMoney,
    validateBeneficiaryStep,
    validateClientStep,
    type ClientMatch,
    type DetailKey,
    type IntakeForm,
    type IntakeLookups,
    type Option,
} from '@/lib/intake-form';
import { formatPeso } from '@/lib/money';
import { cn } from '@/lib/utils';
import {
    assessmentPreview,
    create,
    edit,
    index,
    store,
    submit,
    update,
} from '@/routes/intakes';

type IntakeMeta = {
    id: number;
    status: string;
    saved_at: string | null;
    return_remark: string | null;
    control_number: string | null;
    assessment: string;
};

const statuses: readonly StatusName[] = [
    'Draft',
    'For review',
    'Approved',
    'Released',
    'Returned',
];

function asStatus(value: string): StatusName {
    return statuses.find((status) => status === value) ?? 'Draft';
}

function csrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match?.[1] ? decodeURIComponent(match[1]) : '';
}

function idValue(value: number | ''): string {
    return value === '' ? '' : String(value);
}

function parseId(value: string): number | '' {
    return value === '' ? '' : Number(value);
}

function MobileInput({
    id,
    name,
    value,
    invalid = false,
    onChange,
    'aria-invalid': ariaInvalid,
    'aria-describedby': describedBy,
}: {
    id?: string;
    name?: string;
    value: string;
    invalid?: boolean;
    onChange: (value: string) => void;
    'aria-invalid'?: boolean | 'true' | 'false';
    'aria-describedby'?: string;
    required?: boolean;
}) {
    const showInvalid =
        invalid || ariaInvalid === true || ariaInvalid === 'true';

    return (
        <div className="relative">
            <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-[13px] text-zinc-500">
                +63
            </span>
            <input
                id={id}
                name={name}
                className="field tnum pr-9 pl-11"
                inputMode="tel"
                autoComplete="tel-national"
                placeholder="917 123 4567"
                value={formatMobile(value)}
                aria-invalid={showInvalid || undefined}
                aria-describedby={describedBy}
                onChange={(event) => onChange(mobileDigits(event.target.value))}
            />
            {showInvalid && (
                <CircleAlert
                    className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-red-600"
                    aria-hidden
                />
            )}
        </div>
    );
}

function MoneyInput({
    id,
    name,
    value,
    invalid = false,
    onChange,
    'aria-invalid': ariaInvalid,
    'aria-describedby': describedBy,
}: {
    id?: string;
    name?: string;
    value: string;
    invalid?: boolean;
    onChange: (value: string) => void;
    'aria-invalid'?: boolean | 'true' | 'false';
    'aria-describedby'?: string;
    required?: boolean;
}) {
    const showInvalid =
        invalid || ariaInvalid === true || ariaInvalid === 'true';

    return (
        <div className="relative">
            <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-[13px] text-zinc-500">
                ₱
            </span>
            <input
                id={id}
                name={name}
                className="field tnum pl-7"
                inputMode="decimal"
                value={value}
                aria-invalid={showInvalid || undefined}
                aria-describedby={describedBy}
                onChange={(event) => onChange(event.target.value)}
            />
        </div>
    );
}

function Segmented({
    name,
    value,
    options,
    onChange,
}: {
    name: string;
    value: string;
    options: readonly Option[];
    onChange: (value: string) => void;
}) {
    return (
        <div
            className="grid h-10 grid-cols-2 gap-1 rounded-lg bg-zinc-100 p-1"
            role="radiogroup"
            aria-label={name}
        >
            {options.map((option) => {
                const selected = value === option.value;

                return (
                    <label
                        key={option.value}
                        className={cn(
                            'grid cursor-pointer place-items-center rounded-md text-[13px]',
                            selected
                                ? 'bg-white font-semibold text-zinc-950 shadow-sm ring-1 ring-zinc-200'
                                : 'font-medium text-zinc-500',
                        )}
                    >
                        <input
                            type="radio"
                            name={name}
                            value={option.value}
                            checked={selected}
                            className="sr-only"
                            onChange={() => onChange(option.value)}
                        />
                        {option.label}
                    </label>
                );
            })}
        </div>
    );
}

function Choice({
    title,
    description,
    checked,
    onChange,
}: {
    title: string;
    description: string;
    checked: boolean;
    onChange: () => void;
}) {
    return (
        <label
            className={cn(
                'flex cursor-pointer items-start gap-3 rounded-xl border p-4',
                checked
                    ? 'border-zinc-900 bg-zinc-50 ring-1 ring-zinc-900'
                    : 'border-zinc-200 hover:border-zinc-300',
            )}
        >
            <input
                type="radio"
                name="client_is_beneficiary"
                checked={checked}
                className="mt-0.5 size-4 accent-zinc-900"
                onChange={onChange}
            />
            <span>
                <span className="block text-[13px] font-semibold text-zinc-900">
                    {title}
                </span>
                <span className="mt-0.5 block text-xs text-zinc-500">
                    {description}
                </span>
            </span>
        </label>
    );
}

function displayMoney(value: string): string {
    const clean = stripMoney(value);

    return clean === '' ? '—' : formatPeso(clean);
}

function textOrDash(value: string): string {
    return value.trim() === '' ? '—' : value;
}

export default function IntakeWizard({
    intake,
    form: initialForm,
    lookups,
    step,
    clientMatches,
}: {
    intake: IntakeMeta | null;
    form: IntakeForm;
    lookups: IntakeLookups;
    step: string;
    clientMatches: ClientMatch[];
}) {
    const can = useCan();
    const canSubmit = can('intakes.submit');
    const form = useForm(initialForm);
    const initialStep = Math.max(
        0,
        WIZARD_STEPS.findIndex((item) => item.id === step),
    );
    const [current, setCurrent] = useState(
        initialStep === -1 ? 0 : initialStep,
    );
    const [localErrors, setLocalErrors] = useState<Record<string, string>>({});
    const [clientQuery, setClientQuery] = useState('');
    const [email, setEmail] = useState('');
    const [assessment, setAssessment] = useState(intake?.assessment ?? '');
    const data = form.data;
    const serverErrors = sharedErrors(form.errors);
    const assistance = lookups.assistances.find(
        (item) => item.id === data.assistance_id,
    );
    const detailKeys = detailKeysFor(lookups, data.assistance_id);
    const payeeOptions = showsPayee(assistance?.description)
        ? lookups.payees.filter(
              (payee) =>
                  payee.payee_type === assistance?.description ||
                  payee.id === data.payee_id,
          )
        : [];

    function error(name: string): string | undefined {
        return localErrors[name] ?? serverErrors[name];
    }

    function clearError(name: string): void {
        setLocalErrors((currentErrors) => {
            if (!currentErrors[name]) {
                return currentErrors;
            }

            const next = { ...currentErrors };
            delete next[name];

            return next;
        });
    }

    useEffect(() => {
        const keys = Object.keys(serverErrors);

        if (keys.length === 0) {
            return;
        }

        setCurrent(earliestStep(keys));
    }, [serverErrors]);

    useEffect(() => {
        const term = clientQuery.trim();

        if (term.length < 2) {
            return;
        }

        const timer = window.setTimeout(() => {
            const url = intake
                ? edit.url(intake.id, { query: { client_q: term } })
                : create.url({ query: { client_q: term } });

            router.get(
                url,
                {},
                {
                    only: ['clientMatches'],
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                },
            );
        }, 300);

        return () => window.clearTimeout(timer);
    }, [clientQuery, intake]);

    useEffect(() => {
        if (current !== 5 || data.assistance_id === '') {
            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            void fetch(assessmentPreview.url(), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({
                    assistance_id: data.assistance_id,
                    client_is_beneficiary: data.client_is_beneficiary,
                    client_gender: data.client_gender,
                    beneficiary_gender: data.beneficiary_gender,
                    client_relationship: data.client_relationship,
                    payee_id: data.payee_id,
                    assistance_amount: stripMoney(data.assistance_amount),
                    details: {
                        ...data.details,
                        bill: stripMoney(data.details.bill),
                    },
                }),
                signal: controller.signal,
            })
                .then((response) =>
                    response.ok ? response.json() : { assessment: '' },
                )
                .then((body: { assessment?: string }) => {
                    if (typeof body.assessment === 'string') {
                        setAssessment(body.assessment);
                    }
                })
                .catch(() => undefined);
        }, 300);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [
        current,
        data.assistance_id,
        data.client_is_beneficiary,
        data.client_gender,
        data.beneficiary_gender,
        data.client_relationship,
        data.payee_id,
        data.assistance_amount,
        data.details,
    ]);

    function goTo(index: number): void {
        setCurrent(Math.min(Math.max(index, 0), WIZARD_STEPS.length - 1));
    }

    function goNext(): void {
        const errors =
            current === 0
                ? validateClientStep(data)
                : current === 1
                  ? validateBeneficiaryStep(data)
                  : {};

        if (Object.keys(errors).length > 0) {
            setLocalErrors(errors);

            return;
        }

        setLocalErrors({});
        goTo(current + 1);
    }

    function postBody(submitNow: boolean) {
        return (currentData: IntakeForm) => ({
            ...currentData,
            client_contact_number: mobileDigits(
                currentData.client_contact_number,
            ),
            beneficiary_contact_number: mobileDigits(
                currentData.beneficiary_contact_number,
            ),
            client_earning: stripMoney(currentData.client_earning),
            beneficiary_earnings: stripMoney(currentData.beneficiary_earnings),
            assistance_amount: stripMoney(currentData.assistance_amount),
            family: currentData.family.map((row) => ({
                ...row,
                income: stripMoney(row.income),
            })),
            details: {
                ...currentData.details,
                bill: stripMoney(currentData.details.bill),
            },
            step: WIZARD_STEPS[current]?.id ?? 'client',
            submit: submitNow,
        });
    }

    function saveDraft(): void {
        if (form.processing) {
            return;
        }

        form.transform(postBody(false));

        if (intake) {
            form.put(update.url(intake.id), { preserveScroll: true });
        } else {
            form.post(store.url(), { preserveScroll: true });
        }
    }

    function submitIntake(): void {
        if (!canSubmit || form.processing) {
            return;
        }

        const errors = {
            ...validateClientStep(data),
            ...validateBeneficiaryStep(data),
        };

        if (!data.privacy_consent) {
            errors.privacy_consent =
                'Confirm that the client gave data privacy consent.';
        }

        if (Object.keys(errors).length > 0) {
            setLocalErrors(errors);
            setCurrent(earliestStep(Object.keys(errors)));

            return;
        }

        form.transform(postBody(true));

        if (intake) {
            form.post(submit.url(intake.id));
        } else {
            form.post(store.url());
        }
    }

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (!(event.ctrlKey || event.metaKey)) {
                return;
            }

            if (event.key.toLowerCase() === 's') {
                event.preventDefault();
                saveDraft();
            }

            if (event.key === 'Enter') {
                event.preventDefault();

                if (current < WIZARD_STEPS.length - 1) {
                    goNext();
                } else {
                    submitIntake();
                }
            }
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    });

    function applyClient(match: ClientMatch): void {
        form.setData((currentData) => ({
            ...currentData,
            client_id: match.id,
            client_last_name: match.last_name,
            client_first_name: match.first_name,
            client_middle_name: match.middle_name,
            client_suffix: match.suffix,
            client_birthdate: match.birthdate,
            client_gender: match.gender,
            client_civil_status: match.civil_status,
            client_contact_number: mobileDigits(match.contact_number),
            client_municipality_id: match.municipality_id,
            client_barangay_id: match.barangay_id,
            client_street: match.street,
            client_occupation: match.occupation,
            client_earning: match.earning,
        }));
        setClientQuery('');
    }

    const clientBarangays = barangaysFor(
        lookups.municipalities,
        data.client_municipality_id,
    );
    const beneficiaryBarangays = barangaysFor(
        lookups.municipalities,
        data.beneficiary_municipality_id,
    );
    const clientMunicipality = lookups.municipalities.find(
        (item) => item.id === data.client_municipality_id,
    );
    const age = ageFrom(data.client_birthdate);
    const beneficiaryAge = ageFrom(data.beneficiary_birthdate);
    const stepErrors = Object.keys({ ...serverErrors, ...localErrors }).filter(
        (key) => stepForError(key) === current,
    );
    const reviewer = lookups.reviewers.find(
        (item) => item.id === data.reviewed_by,
    );
    const fund = lookups.fundSources.find(
        (item) => item.id === data.fund_source_id,
    );
    const typeLabel = optionLabel(lookups.intakeTypes, data.intake_type);
    const familyIncome = data.family.reduce((sum, row) => {
        const amount = Number(stripMoney(row.income));

        return sum + (Number.isFinite(amount) ? amount : 0);
    }, 0);
    const nextLabel = WIZARD_STEPS[current + 1]?.label ?? 'Review';
    const title = intake?.status === 'Returned' ? 'Edit intake' : 'New intake';

    return (
        <>
            <Head title={title} />
            <PageHeader
                title={title}
                subtitle={
                    intake?.control_number
                        ? `Control number ${intake.control_number}.`
                        : 'Control number is assigned when the intake is submitted.'
                }
                crumbs={[
                    { title: 'General Intakes', href: index() },
                    { title, href: intake ? edit.url(intake.id) : create() },
                ]}
                actions={
                    <div className="flex items-center gap-3">
                        {intake?.saved_at && (
                            <span className="flex items-center gap-1.5 text-xs text-zinc-500">
                                <Check
                                    className="size-3.5 text-emerald-600"
                                    aria-hidden
                                />
                                Draft saved {intake.saved_at}
                            </span>
                        )}
                        <Button variant="ghost" asChild>
                            <Link href={index()}>Cancel</Link>
                        </Button>
                    </div>
                }
            />
            <FlashStatus />
            <Wizard
                steps={WIZARD_STEPS}
                current={current}
                onStep={goTo}
                sidebar={
                    current === 5 ? (
                        <ReviewSidebar
                            data={data}
                            lookups={lookups}
                            status={asStatus(intake?.status ?? 'Draft')}
                            typeLabel={typeLabel}
                            fundTitle={fund?.title}
                            assistanceName={assistance?.name}
                            reviewerName={reviewer?.name}
                            onView={goTo}
                        />
                    ) : (
                        <ClientSidebar
                            data={data}
                            lookups={lookups}
                            status={asStatus(intake?.status ?? 'Draft')}
                            current={current}
                            localErrors={localErrors}
                            serverErrors={serverErrors}
                        />
                    )
                }
                footer={
                    <div className="flex items-center gap-2 px-4 py-3 lg:px-8">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={current === 0 || form.processing}
                            onClick={() => goTo(current - 1)}
                        >
                            <ArrowLeft className="size-4" />
                            <span className="hidden sm:inline">Back</span>
                        </Button>
                        <p className="hidden text-xs text-zinc-500 md:block md:pl-2">
                            Step {current + 1} of 6 ·{' '}
                            <span className="text-zinc-700">
                                {WIZARD_STEPS[current]?.label}
                            </span>
                        </p>
                        <div className="ml-auto flex items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                                onClick={saveDraft}
                            >
                                <Save className="size-4" />
                                {current === 5 ? 'Save as draft' : 'Save draft'}
                            </Button>
                            {current < 5 ? (
                                <Button
                                    type="button"
                                    disabled={form.processing}
                                    onClick={goNext}
                                >
                                    Next: {nextLabel}
                                    <ArrowRight className="size-4" />
                                </Button>
                            ) : (
                                canSubmit && (
                                    <Button
                                        type="button"
                                        disabled={form.processing}
                                        onClick={submitIntake}
                                    >
                                        <Check className="size-4" />
                                        Submit for review
                                    </Button>
                                )
                            )}
                        </div>
                    </div>
                }
            >
                {intake?.return_remark && (
                    <div
                        role="status"
                        className="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[13px] text-red-800"
                    >
                        <CircleAlert className="mt-0.5 size-4 shrink-0" />
                        <p>
                            <b className="font-semibold">Returned.</b>{' '}
                            {intake.return_remark}
                        </p>
                    </div>
                )}
                {stepErrors.length > 0 && (
                    <div
                        role="alert"
                        className="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[13px] text-red-800"
                    >
                        <CircleAlert className="mt-0.5 size-4 shrink-0" />
                        <p>
                            <b className="font-semibold">
                                {stepErrors.length}{' '}
                                {stepErrors.length === 1
                                    ? 'field needs'
                                    : 'fields need'}{' '}
                                attention
                            </b>{' '}
                            before you continue.
                        </p>
                    </div>
                )}
                {current === 5 && stepErrors.length === 0 && (
                    <div
                        role="status"
                        className="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] text-emerald-900"
                    >
                        <Check className="mt-0.5 size-4 shrink-0" />
                        <p>
                            <b className="font-semibold">
                                Everything required is filled in.
                            </b>{' '}
                            Check the details below, then submit the intake for
                            review.
                        </p>
                    </div>
                )}

                {current === 0 && (
                    <>
                        <div className="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-4 sm:flex-row sm:items-center">
                            <span className="grid size-9 shrink-0 place-items-center rounded-lg bg-zinc-100 text-zinc-600">
                                <Search className="size-4" />
                            </span>
                            <div className="flex-1">
                                <p className="text-[13px] font-semibold text-zinc-900">
                                    Returning client?
                                </p>
                                <p className="text-xs text-zinc-500">
                                    Search existing records by name. Picking one
                                    fills this step and keeps their assistance
                                    history together.
                                </p>
                            </div>
                            <div className="relative w-full sm:w-72">
                                <label
                                    className="sr-only"
                                    htmlFor="client-search"
                                >
                                    Find existing client
                                </label>
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
                                <input
                                    id="client-search"
                                    className="field h-9 pl-9 text-[13px]"
                                    placeholder="Name"
                                    value={clientQuery}
                                    onChange={(event) =>
                                        setClientQuery(event.target.value)
                                    }
                                />
                                {clientQuery.trim().length >= 2 &&
                                    clientMatches.length > 0 && (
                                        <ul className="absolute z-10 mt-1 max-h-60 w-full overflow-auto rounded-lg border border-zinc-200 bg-white py-1 shadow-lg">
                                            {clientMatches.map((match) => (
                                                <li key={match.id}>
                                                    <button
                                                        type="button"
                                                        className="block w-full px-3 py-2 text-left text-[13px] hover:bg-zinc-50"
                                                        onClick={() =>
                                                            applyClient(match)
                                                        }
                                                    >
                                                        <span className="font-medium text-zinc-900">
                                                            {match.label}
                                                        </span>
                                                        <span className="mt-0.5 block text-xs text-zinc-500">
                                                            {[
                                                                match.barangay_name,
                                                                match.municipality_name,
                                                            ]
                                                                .filter(Boolean)
                                                                .join(', ')}
                                                        </span>
                                                    </button>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                            </div>
                        </div>
                        <WizardSection
                            icon={<User className="size-4" />}
                            title="Personal information"
                            description="Use the name exactly as it appears on a valid ID."
                        >
                            <div className="grid gap-x-4 gap-y-5 sm:grid-cols-2 xl:grid-cols-12">
                                <FormField
                                    name="client_last_name"
                                    label="Last name"
                                    required
                                    error={error('client_last_name')}
                                    className="xl:col-span-4"
                                >
                                    <input
                                        className="field"
                                        value={data.client_last_name}
                                        autoComplete="family-name"
                                        onChange={(event) => {
                                            clearError('client_last_name');
                                            form.setData(
                                                'client_last_name',
                                                event.target.value,
                                            );
                                        }}
                                    />
                                </FormField>
                                <FormField
                                    name="client_first_name"
                                    label="First name"
                                    required
                                    error={error('client_first_name')}
                                    className="xl:col-span-4"
                                >
                                    <input
                                        className="field"
                                        value={data.client_first_name}
                                        autoComplete="given-name"
                                        onChange={(event) => {
                                            clearError('client_first_name');
                                            form.setData(
                                                'client_first_name',
                                                event.target.value,
                                            );
                                        }}
                                    />
                                </FormField>
                                <FormField
                                    name="client_middle_name"
                                    label="Middle name"
                                    error={error('client_middle_name')}
                                    className="xl:col-span-4"
                                >
                                    <input
                                        className="field"
                                        value={data.client_middle_name}
                                        autoComplete="additional-name"
                                        onChange={(event) =>
                                            form.setData(
                                                'client_middle_name',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </FormField>
                                <FormField
                                    name="client_suffix"
                                    label="Suffix"
                                    error={error('client_suffix')}
                                    className="xl:col-span-2"
                                >
                                    <select
                                        className="field"
                                        value={data.client_suffix}
                                        onChange={(event) =>
                                            form.setData(
                                                'client_suffix',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">None</option>
                                        {lookups.options.suffixes.map(
                                            (suffix) => (
                                                <option
                                                    key={suffix}
                                                    value={suffix}
                                                >
                                                    {suffix}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                </FormField>
                                <div className="xl:col-span-4">
                                    <div className="mb-1.5 flex items-baseline gap-2">
                                        <label
                                            htmlFor="client_birthdate"
                                            className="text-[13px] font-medium text-zinc-800"
                                        >
                                            Birth date
                                            <span
                                                className="text-red-600"
                                                aria-hidden
                                            >
                                                {' '}
                                                *
                                            </span>
                                        </label>
                                        {age !== null && (
                                            <span className="ml-auto text-[11.5px] text-zinc-400">
                                                Age {age}
                                            </span>
                                        )}
                                    </div>
                                    <input
                                        id="client_birthdate"
                                        name="client_birthdate"
                                        type="date"
                                        className="field tnum"
                                        value={data.client_birthdate}
                                        aria-invalid={
                                            !!error('client_birthdate')
                                        }
                                        onChange={(event) => {
                                            clearError('client_birthdate');
                                            form.setData(
                                                'client_birthdate',
                                                event.target.value,
                                            );
                                        }}
                                    />
                                    {error('client_birthdate') && (
                                        <p className="mt-1.5 flex items-start gap-1 text-xs font-medium text-red-600">
                                            <CircleAlert className="mt-0.5 size-3.5" />
                                            {error('client_birthdate')}
                                        </p>
                                    )}
                                </div>
                                <fieldset className="xl:col-span-3">
                                    <legend className="mb-1.5 text-[13px] font-medium text-zinc-800">
                                        Sex
                                        <span
                                            className="text-red-600"
                                            aria-hidden
                                        >
                                            {' '}
                                            *
                                        </span>
                                    </legend>
                                    <Segmented
                                        name="client_gender"
                                        value={data.client_gender}
                                        options={lookups.options.genders}
                                        onChange={(value) => {
                                            clearError('client_gender');
                                            form.setData(
                                                'client_gender',
                                                value,
                                            );
                                        }}
                                    />
                                    {error('client_gender') && (
                                        <p className="mt-1.5 text-xs font-medium text-red-600">
                                            {error('client_gender')}
                                        </p>
                                    )}
                                </fieldset>
                                <FormField
                                    name="client_civil_status"
                                    label="Civil status"
                                    required
                                    error={error('client_civil_status')}
                                    className="xl:col-span-3"
                                >
                                    <select
                                        className="field"
                                        value={data.client_civil_status}
                                        onChange={(event) => {
                                            clearError('client_civil_status');
                                            form.setData(
                                                'client_civil_status',
                                                event.target.value,
                                            );
                                        }}
                                    >
                                        <option value="">Select</option>
                                        {lookups.options.civilStatuses.map(
                                            (option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                </FormField>
                                <FormField
                                    name="client_contact_number"
                                    label="Mobile number"
                                    required
                                    error={error('client_contact_number')}
                                    className="xl:col-span-6"
                                >
                                    <MobileInput
                                        value={data.client_contact_number}
                                        invalid={
                                            !!error('client_contact_number')
                                        }
                                        onChange={(value) => {
                                            clearError('client_contact_number');
                                            form.setData(
                                                'client_contact_number',
                                                value,
                                            );
                                        }}
                                    />
                                </FormField>
                                <FormField
                                    name="client_email"
                                    label="Email"
                                    className="xl:col-span-6"
                                >
                                    <input
                                        className="field"
                                        type="email"
                                        placeholder="name@example.com"
                                        autoComplete="email"
                                        value={email}
                                        onChange={(event) =>
                                            setEmail(event.target.value)
                                        }
                                    />
                                </FormField>
                            </div>
                        </WizardSection>
                        <WizardSection
                            icon={<MapPin className="size-4" />}
                            title="Address"
                            description="Barangay options follow the selected city or municipality."
                        >
                            <div className="grid gap-x-4 gap-y-5 sm:grid-cols-2 xl:grid-cols-12">
                                <FormField
                                    name="province"
                                    label="Province"
                                    required
                                    optionalLabel={null}
                                    hint="Fixed for this office."
                                    className="xl:col-span-4"
                                >
                                    <select
                                        className="field"
                                        disabled
                                        value={lookups.options.province}
                                    >
                                        <option>
                                            {lookups.options.province}
                                        </option>
                                    </select>
                                </FormField>
                                <FormField
                                    name="client_municipality_id"
                                    label="City / Municipality"
                                    required
                                    error={error('client_municipality_id')}
                                    className="xl:col-span-4"
                                >
                                    <select
                                        className="field"
                                        value={idValue(
                                            data.client_municipality_id,
                                        )}
                                        onChange={(event) => {
                                            clearError(
                                                'client_municipality_id',
                                            );
                                            clearError('client_barangay_id');
                                            form.setData((currentData) => ({
                                                ...currentData,
                                                client_municipality_id: parseId(
                                                    event.target.value,
                                                ),
                                                client_barangay_id: '',
                                            }));
                                        }}
                                    >
                                        <option value="">Select</option>
                                        {lookups.municipalities.map(
                                            (municipality) => (
                                                <option
                                                    key={municipality.id}
                                                    value={municipality.id}
                                                >
                                                    {municipality.name}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                </FormField>
                                <FormField
                                    name="client_barangay_id"
                                    label="Barangay"
                                    required
                                    error={error('client_barangay_id')}
                                    hint={
                                        clientMunicipality
                                            ? `${clientBarangays.length} barangays in ${clientMunicipality.name}`
                                            : undefined
                                    }
                                    className="xl:col-span-4"
                                >
                                    <select
                                        className="field"
                                        value={idValue(data.client_barangay_id)}
                                        disabled={
                                            data.client_municipality_id === ''
                                        }
                                        onChange={(event) => {
                                            clearError('client_barangay_id');
                                            form.setData(
                                                'client_barangay_id',
                                                parseId(event.target.value),
                                            );
                                        }}
                                    >
                                        <option value="">Select</option>
                                        {clientBarangays.map((barangay) => (
                                            <option
                                                key={barangay.id}
                                                value={barangay.id}
                                            >
                                                {barangay.name}
                                            </option>
                                        ))}
                                    </select>
                                </FormField>
                                <FormField
                                    name="client_street"
                                    label="Street, house no. or purok"
                                    error={error('client_street')}
                                    className="sm:col-span-2 xl:col-span-12"
                                >
                                    <input
                                        className="field"
                                        value={data.client_street}
                                        autoComplete="address-line1"
                                        onChange={(event) =>
                                            form.setData(
                                                'client_street',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </FormField>
                            </div>
                        </WizardSection>
                        <WizardSection
                            icon={<Briefcase className="size-4" />}
                            title="Livelihood"
                            description="Helps social workers assess eligibility."
                        >
                            <div className="grid gap-x-4 gap-y-5 sm:grid-cols-2">
                                <FormField
                                    name="client_occupation"
                                    label="Occupation"
                                    error={error('client_occupation')}
                                >
                                    <input
                                        className="field"
                                        value={data.client_occupation}
                                        onChange={(event) =>
                                            form.setData(
                                                'client_occupation',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </FormField>
                                <FormField
                                    name="client_earning"
                                    label="Monthly income"
                                    error={error('client_earning')}
                                >
                                    <MoneyInput
                                        value={data.client_earning}
                                        invalid={!!error('client_earning')}
                                        onChange={(value) =>
                                            form.setData(
                                                'client_earning',
                                                value,
                                            )
                                        }
                                    />
                                </FormField>
                            </div>
                        </WizardSection>
                        <WizardSection
                            icon={<Users className="size-4" />}
                            title="Beneficiary"
                            description="Tell us who will receive the assistance."
                        >
                            <fieldset>
                                <legend className="mb-3 text-[13px] font-medium text-zinc-800">
                                    Who is the assistance for?
                                    <span className="text-red-600" aria-hidden>
                                        {' '}
                                        *
                                    </span>
                                </legend>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <Choice
                                        title="The client"
                                        description="The client is also the beneficiary. The Beneficiary step will be skipped."
                                        checked={data.client_is_beneficiary}
                                        onChange={() =>
                                            form.setData(
                                                'client_is_beneficiary',
                                                true,
                                            )
                                        }
                                    />
                                    <Choice
                                        title="Someone else"
                                        description="You will enter the beneficiary on the next step."
                                        checked={!data.client_is_beneficiary}
                                        onChange={() =>
                                            form.setData(
                                                'client_is_beneficiary',
                                                false,
                                            )
                                        }
                                    />
                                </div>
                            </fieldset>
                            {!data.client_is_beneficiary && (
                                <div className="mt-5 max-w-sm">
                                    <FormField
                                        name="client_relationship"
                                        label="Relationship to beneficiary"
                                        required
                                        error={error('client_relationship')}
                                    >
                                        <select
                                            className="field"
                                            value={data.client_relationship}
                                            onChange={(event) => {
                                                clearError(
                                                    'client_relationship',
                                                );
                                                form.setData(
                                                    'client_relationship',
                                                    event.target.value,
                                                );
                                            }}
                                        >
                                            <option value="">Select</option>
                                            {lookups.options.relationships.map(
                                                (option) => (
                                                    <option
                                                        key={option.value}
                                                        value={option.value}
                                                    >
                                                        {option.label}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                    </FormField>
                                </div>
                            )}
                        </WizardSection>
                    </>
                )}

                {current === 1 &&
                    (data.client_is_beneficiary ? (
                        <WizardSection
                            icon={<Users className="size-4" />}
                            title="Beneficiary"
                            description="The client is the beneficiary, so this step has nothing else to enter."
                        >
                            <p className="text-[13px] text-zinc-600">
                                Change “Who is the assistance for?” on the
                                Client step if the assistance is for someone
                                else.
                            </p>
                        </WizardSection>
                    ) : (
                        <WizardSection
                            icon={<Users className="size-4" />}
                            title="Beneficiary"
                            description="The person who will receive the assistance."
                        >
                            <div className="grid gap-x-4 gap-y-5 sm:grid-cols-2 xl:grid-cols-12">
                                <TextField
                                    name="beneficiary_last_name"
                                    label="Last name"
                                    required
                                    value={data.beneficiary_last_name}
                                    error={error('beneficiary_last_name')}
                                    className="xl:col-span-4"
                                    onChange={(value) => {
                                        clearError('beneficiary_last_name');
                                        form.setData(
                                            'beneficiary_last_name',
                                            value,
                                        );
                                    }}
                                />
                                <TextField
                                    name="beneficiary_first_name"
                                    label="First name"
                                    required
                                    value={data.beneficiary_first_name}
                                    error={error('beneficiary_first_name')}
                                    className="xl:col-span-4"
                                    onChange={(value) => {
                                        clearError('beneficiary_first_name');
                                        form.setData(
                                            'beneficiary_first_name',
                                            value,
                                        );
                                    }}
                                />
                                <TextField
                                    name="beneficiary_middle_name"
                                    label="Middle name"
                                    value={data.beneficiary_middle_name}
                                    error={error('beneficiary_middle_name')}
                                    className="xl:col-span-4"
                                    onChange={(value) =>
                                        form.setData(
                                            'beneficiary_middle_name',
                                            value,
                                        )
                                    }
                                />
                                <FormField
                                    name="beneficiary_suffix"
                                    label="Suffix"
                                    error={error('beneficiary_suffix')}
                                    className="xl:col-span-2"
                                >
                                    <select
                                        className="field"
                                        value={data.beneficiary_suffix}
                                        onChange={(event) =>
                                            form.setData(
                                                'beneficiary_suffix',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">None</option>
                                        {lookups.options.suffixes.map(
                                            (suffix) => (
                                                <option
                                                    key={suffix}
                                                    value={suffix}
                                                >
                                                    {suffix}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                </FormField>
                                <FormField
                                    name="beneficiary_birthdate"
                                    label="Birth date"
                                    hint={
                                        beneficiaryAge !== null
                                            ? `Age ${beneficiaryAge}`
                                            : undefined
                                    }
                                    error={error('beneficiary_birthdate')}
                                    className="xl:col-span-4"
                                >
                                    <input
                                        type="date"
                                        className="field tnum"
                                        value={data.beneficiary_birthdate}
                                        onChange={(event) =>
                                            form.setData(
                                                'beneficiary_birthdate',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </FormField>
                                <fieldset className="xl:col-span-3">
                                    <legend className="mb-1.5 text-[13px] font-medium text-zinc-800">
                                        Sex
                                        <span
                                            className="text-red-600"
                                            aria-hidden
                                        >
                                            {' '}
                                            *
                                        </span>
                                    </legend>
                                    <Segmented
                                        name="beneficiary_gender"
                                        value={data.beneficiary_gender}
                                        options={lookups.options.genders}
                                        onChange={(value) => {
                                            clearError('beneficiary_gender');
                                            form.setData(
                                                'beneficiary_gender',
                                                value,
                                            );
                                        }}
                                    />
                                </fieldset>
                                <FormField
                                    name="beneficiary_civil_status"
                                    label="Civil status"
                                    required
                                    error={error('beneficiary_civil_status')}
                                    className="xl:col-span-3"
                                >
                                    <select
                                        className="field"
                                        value={data.beneficiary_civil_status}
                                        onChange={(event) => {
                                            clearError(
                                                'beneficiary_civil_status',
                                            );
                                            form.setData(
                                                'beneficiary_civil_status',
                                                event.target.value,
                                            );
                                        }}
                                    >
                                        <option value="">Select</option>
                                        {lookups.options.civilStatuses.map(
                                            (option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                </FormField>
                                <FormField
                                    name="beneficiary_contact_number"
                                    label="Contact number"
                                    error={error('beneficiary_contact_number')}
                                    className="xl:col-span-6"
                                >
                                    <MobileInput
                                        value={data.beneficiary_contact_number}
                                        invalid={
                                            !!error(
                                                'beneficiary_contact_number',
                                            )
                                        }
                                        onChange={(value) => {
                                            clearError(
                                                'beneficiary_contact_number',
                                            );
                                            form.setData(
                                                'beneficiary_contact_number',
                                                value,
                                            );
                                        }}
                                    />
                                </FormField>
                                <TextField
                                    name="beneficiary_occupation"
                                    label="Occupation"
                                    value={data.beneficiary_occupation}
                                    error={error('beneficiary_occupation')}
                                    className="xl:col-span-6"
                                    onChange={(value) =>
                                        form.setData(
                                            'beneficiary_occupation',
                                            value,
                                        )
                                    }
                                />
                                <FormField
                                    name="beneficiary_earnings"
                                    label="Monthly earnings"
                                    error={error('beneficiary_earnings')}
                                    className="xl:col-span-6"
                                >
                                    <MoneyInput
                                        value={data.beneficiary_earnings}
                                        invalid={
                                            !!error('beneficiary_earnings')
                                        }
                                        onChange={(value) =>
                                            form.setData(
                                                'beneficiary_earnings',
                                                value,
                                            )
                                        }
                                    />
                                </FormField>
                                <label className="flex items-start gap-3 sm:col-span-2 xl:col-span-12">
                                    <Checkbox
                                        checked={data.beneficiary_same_address}
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                'beneficiary_same_address',
                                                checked === true,
                                            )
                                        }
                                    />
                                    <span className="text-[13px] text-zinc-800">
                                        Same address as the client
                                    </span>
                                </label>
                                {!data.beneficiary_same_address && (
                                    <>
                                        <FormField
                                            name="beneficiary_municipality_id"
                                            label="City / Municipality"
                                            required
                                            error={error(
                                                'beneficiary_municipality_id',
                                            )}
                                            className="xl:col-span-6"
                                        >
                                            <select
                                                className="field"
                                                value={idValue(
                                                    data.beneficiary_municipality_id,
                                                )}
                                                onChange={(event) => {
                                                    clearError(
                                                        'beneficiary_municipality_id',
                                                    );
                                                    form.setData(
                                                        (currentData) => ({
                                                            ...currentData,
                                                            beneficiary_municipality_id:
                                                                parseId(
                                                                    event.target
                                                                        .value,
                                                                ),
                                                            beneficiary_barangay_id:
                                                                '',
                                                        }),
                                                    );
                                                }}
                                            >
                                                <option value="">Select</option>
                                                {lookups.municipalities.map(
                                                    (municipality) => (
                                                        <option
                                                            key={
                                                                municipality.id
                                                            }
                                                            value={
                                                                municipality.id
                                                            }
                                                        >
                                                            {municipality.name}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        </FormField>
                                        <FormField
                                            name="beneficiary_barangay_id"
                                            label="Barangay"
                                            required
                                            error={error(
                                                'beneficiary_barangay_id',
                                            )}
                                            hint={
                                                beneficiaryBarangays.length > 0
                                                    ? `${beneficiaryBarangays.length} active barangays`
                                                    : undefined
                                            }
                                            className="xl:col-span-6"
                                        >
                                            <select
                                                className="field"
                                                value={idValue(
                                                    data.beneficiary_barangay_id,
                                                )}
                                                onChange={(event) => {
                                                    clearError(
                                                        'beneficiary_barangay_id',
                                                    );
                                                    form.setData(
                                                        'beneficiary_barangay_id',
                                                        parseId(
                                                            event.target.value,
                                                        ),
                                                    );
                                                }}
                                            >
                                                <option value="">Select</option>
                                                {beneficiaryBarangays.map(
                                                    (barangay) => (
                                                        <option
                                                            key={barangay.id}
                                                            value={barangay.id}
                                                        >
                                                            {barangay.name}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        </FormField>
                                        <TextField
                                            name="beneficiary_street"
                                            label="Street, house no. or purok"
                                            value={data.beneficiary_street}
                                            error={error('beneficiary_street')}
                                            className="sm:col-span-2 xl:col-span-12"
                                            onChange={(value) =>
                                                form.setData(
                                                    'beneficiary_street',
                                                    value,
                                                )
                                            }
                                        />
                                    </>
                                )}
                            </div>
                        </WizardSection>
                    ))}

                {current === 2 && (
                    <WizardSection
                        icon={<Users className="size-4" />}
                        title="Family"
                        description="Household members living with the beneficiary. This step is optional."
                        action={
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    form.setData('family', [
                                        ...data.family,
                                        {
                                            name: '',
                                            gender: '',
                                            civil_status: '',
                                            relationship: '',
                                            education: '',
                                            occupation: '',
                                            income: '',
                                        },
                                    ])
                                }
                            >
                                Add member
                            </Button>
                        }
                    >
                        {data.family.length === 0 ? (
                            <p className="text-[13px] text-zinc-500">
                                No household members yet. Add one if the family
                                composition should be on the intake.
                            </p>
                        ) : (
                            <div className="space-y-4">
                                {data.family.map((row, index) => (
                                    <div
                                        key={index}
                                        className="grid gap-3 rounded-xl border border-zinc-200 p-4 sm:grid-cols-2 xl:grid-cols-4"
                                    >
                                        <TextField
                                            name={`family.${index}.name`}
                                            label="Full name"
                                            required
                                            value={row.name}
                                            error={error(
                                                `family.${index}.name`,
                                            )}
                                            onChange={(value) =>
                                                updateFamily(
                                                    form,
                                                    index,
                                                    'name',
                                                    value,
                                                )
                                            }
                                        />
                                        <TextField
                                            name={`family.${index}.relationship`}
                                            label="Relationship"
                                            value={row.relationship}
                                            error={error(
                                                `family.${index}.relationship`,
                                            )}
                                            onChange={(value) =>
                                                updateFamily(
                                                    form,
                                                    index,
                                                    'relationship',
                                                    value,
                                                )
                                            }
                                        />
                                        <TextField
                                            name={`family.${index}.gender`}
                                            label="Sex"
                                            value={row.gender}
                                            error={error(
                                                `family.${index}.gender`,
                                            )}
                                            onChange={(value) =>
                                                updateFamily(
                                                    form,
                                                    index,
                                                    'gender',
                                                    value,
                                                )
                                            }
                                        />
                                        <TextField
                                            name={`family.${index}.civil_status`}
                                            label="Civil status"
                                            value={row.civil_status}
                                            error={error(
                                                `family.${index}.civil_status`,
                                            )}
                                            onChange={(value) =>
                                                updateFamily(
                                                    form,
                                                    index,
                                                    'civil_status',
                                                    value,
                                                )
                                            }
                                        />
                                        <FormField
                                            name={`family.${index}.education`}
                                            label="Education"
                                            error={error(
                                                `family.${index}.education`,
                                            )}
                                        >
                                            <select
                                                className="field"
                                                value={row.education}
                                                onChange={(event) =>
                                                    updateFamily(
                                                        form,
                                                        index,
                                                        'education',
                                                        event.target.value,
                                                    )
                                                }
                                            >
                                                <option value="">Select</option>
                                                {lookups.options.education.map(
                                                    (option) => (
                                                        <option
                                                            key={option.value}
                                                            value={option.value}
                                                        >
                                                            {option.label}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        </FormField>
                                        <TextField
                                            name={`family.${index}.occupation`}
                                            label="Occupation"
                                            value={row.occupation}
                                            error={error(
                                                `family.${index}.occupation`,
                                            )}
                                            onChange={(value) =>
                                                updateFamily(
                                                    form,
                                                    index,
                                                    'occupation',
                                                    value,
                                                )
                                            }
                                        />
                                        <FormField
                                            name={`family.${index}.income`}
                                            label="Monthly income"
                                            error={error(
                                                `family.${index}.income`,
                                            )}
                                        >
                                            <MoneyInput
                                                value={row.income}
                                                invalid={
                                                    !!error(
                                                        `family.${index}.income`,
                                                    )
                                                }
                                                onChange={(value) =>
                                                    updateFamily(
                                                        form,
                                                        index,
                                                        'income',
                                                        value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                        <div className="flex items-end">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                onClick={() =>
                                                    form.setData(
                                                        'family',
                                                        data.family.filter(
                                                            (_, rowIndex) =>
                                                                rowIndex !==
                                                                index,
                                                        ),
                                                    )
                                                }
                                            >
                                                Remove
                                            </Button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </WizardSection>
                )}

                {current === 3 && (
                    <WizardSection
                        icon={<Heart className="size-4" />}
                        title="Sector & Assistance"
                        description="Sector, assistance category, and the amount requested."
                    >
                        <div className="space-y-6">
                            <fieldset>
                                <legend className="mb-2 text-[13px] font-medium text-zinc-800">
                                    Client sector
                                    <span className="ml-1 text-[11px] font-normal text-zinc-400">
                                        Optional
                                    </span>
                                </legend>
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {lookups.options.sectors.map((option) => (
                                        <label
                                            key={option.value}
                                            className="flex items-center gap-2 text-[13px] text-zinc-800"
                                        >
                                            <Checkbox
                                                checked={data.sub_category.includes(
                                                    option.value,
                                                )}
                                                onCheckedChange={(checked) =>
                                                    form.setData(
                                                        'sub_category',
                                                        checked === true
                                                            ? [
                                                                  ...data.sub_category,
                                                                  option.value,
                                                              ]
                                                            : data.sub_category.filter(
                                                                  (item) =>
                                                                      item !==
                                                                      option.value,
                                                              ),
                                                    )
                                                }
                                            />
                                            {option.label}
                                        </label>
                                    ))}
                                </div>
                            </fieldset>
                            <div className="grid gap-x-4 gap-y-5 sm:grid-cols-2">
                                <FormField
                                    name="disability"
                                    label="Type of disability"
                                    error={error('disability')}
                                >
                                    <select
                                        className="field"
                                        value={data.disability}
                                        onChange={(event) =>
                                            form.setData(
                                                'disability',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">None</option>
                                        {lookups.options.disabilities.map(
                                            (option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                </FormField>
                                <FormField
                                    name="assistance_id"
                                    label="Assistance"
                                    error={error('assistance_id')}
                                >
                                    <select
                                        className="field"
                                        value={idValue(data.assistance_id)}
                                        onChange={(event) =>
                                            form.setData(
                                                'assistance_id',
                                                parseId(event.target.value),
                                            )
                                        }
                                    >
                                        <option value="">Select</option>
                                        {lookups.assistances.map((item) => (
                                            <option
                                                key={item.id}
                                                value={item.id}
                                            >
                                                {item.name}
                                            </option>
                                        ))}
                                    </select>
                                </FormField>
                                {showsPayee(assistance?.description) && (
                                    <FormField
                                        name="payee_id"
                                        label="Payee"
                                        required={
                                            assistance?.description ===
                                            'hospital'
                                        }
                                        error={error('payee_id')}
                                        className="sm:col-span-2"
                                    >
                                        <select
                                            className="field"
                                            value={idValue(data.payee_id)}
                                            onChange={(event) =>
                                                form.setData(
                                                    'payee_id',
                                                    parseId(event.target.value),
                                                )
                                            }
                                        >
                                            <option value="">Select</option>
                                            {payeeOptions.map((payee) => (
                                                <option
                                                    key={payee.id}
                                                    value={payee.id}
                                                >
                                                    {payee.name}
                                                </option>
                                            ))}
                                        </select>
                                    </FormField>
                                )}
                                {detailKeys.map((key) => (
                                    <DetailField
                                        key={key}
                                        detailKey={key}
                                        description={
                                            assistance?.description ?? null
                                        }
                                        label={
                                            lookups.options.detailLabels[key]
                                        }
                                        value={data.details[key]}
                                        error={error(`details.${key}`)}
                                        onChange={(value) =>
                                            form.setData('details', {
                                                ...data.details,
                                                [key]: value,
                                            })
                                        }
                                    />
                                ))}
                                <FormField
                                    name="fund_source_id"
                                    label="Fund source"
                                    error={error('fund_source_id')}
                                >
                                    <select
                                        className="field"
                                        value={idValue(data.fund_source_id)}
                                        onChange={(event) =>
                                            form.setData(
                                                'fund_source_id',
                                                parseId(event.target.value),
                                            )
                                        }
                                    >
                                        <option value="">Select</option>
                                        {lookups.fundSources.map((source) => (
                                            <option
                                                key={source.id}
                                                value={source.id}
                                            >
                                                {source.title}
                                            </option>
                                        ))}
                                    </select>
                                </FormField>
                                <FormField
                                    name="reviewed_by"
                                    label="Reviewer"
                                    error={error('reviewed_by')}
                                >
                                    <select
                                        className="field"
                                        value={idValue(data.reviewed_by)}
                                        onChange={(event) =>
                                            form.setData(
                                                'reviewed_by',
                                                parseId(event.target.value),
                                            )
                                        }
                                    >
                                        <option value="">Select</option>
                                        {lookups.reviewers.map((person) => (
                                            <option
                                                key={person.id}
                                                value={person.id}
                                            >
                                                {person.name}
                                            </option>
                                        ))}
                                    </select>
                                </FormField>
                                <FormField
                                    name="assistance_amount"
                                    label="Assistance amount"
                                    error={error('assistance_amount')}
                                >
                                    <MoneyInput
                                        value={data.assistance_amount}
                                        invalid={!!error('assistance_amount')}
                                        onChange={(value) =>
                                            form.setData(
                                                'assistance_amount',
                                                value,
                                            )
                                        }
                                    />
                                </FormField>
                            </div>
                        </div>
                    </WizardSection>
                )}

                {current === 4 && (
                    <WizardSection
                        icon={<ClipboardList className="size-4" />}
                        title="Intake info"
                        description="How the client arrived, and the records attached."
                    >
                        <div className="grid gap-x-4 gap-y-5 sm:grid-cols-2">
                            <fieldset>
                                <legend className="mb-1.5 text-[13px] font-medium text-zinc-800">
                                    Intake type
                                    <span className="text-red-600" aria-hidden>
                                        {' '}
                                        *
                                    </span>
                                </legend>
                                <div className="grid gap-2">
                                    {lookups.intakeTypes.map((option) => (
                                        <label
                                            key={option.value}
                                            className={cn(
                                                'flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-[13px]',
                                                data.intake_type ===
                                                    option.value
                                                    ? 'border-zinc-900 font-semibold'
                                                    : 'border-zinc-200',
                                            )}
                                        >
                                            <input
                                                type="radio"
                                                name="intake_type"
                                                className="size-4 accent-zinc-900"
                                                checked={
                                                    data.intake_type ===
                                                    option.value
                                                }
                                                onChange={() =>
                                                    form.setData(
                                                        'intake_type',
                                                        option.value,
                                                    )
                                                }
                                            />
                                            {option.label}
                                        </label>
                                    ))}
                                </div>
                                {error('intake_type') && (
                                    <p className="mt-1.5 text-xs font-medium text-red-600">
                                        {error('intake_type')}
                                    </p>
                                )}
                            </fieldset>
                            <fieldset>
                                <legend className="mb-1.5 text-[13px] font-medium text-zinc-800">
                                    Intake source
                                    <span className="text-red-600" aria-hidden>
                                        {' '}
                                        *
                                    </span>
                                </legend>
                                <div className="grid gap-2">
                                    {lookups.intakeSources.map((option) => (
                                        <label
                                            key={option.value}
                                            className={cn(
                                                'flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-[13px]',
                                                data.intake_source ===
                                                    option.value
                                                    ? 'border-zinc-900 font-semibold'
                                                    : 'border-zinc-200',
                                            )}
                                        >
                                            <input
                                                type="radio"
                                                name="intake_source"
                                                className="size-4 accent-zinc-900"
                                                checked={
                                                    data.intake_source ===
                                                    option.value
                                                }
                                                onChange={() =>
                                                    form.setData(
                                                        'intake_source',
                                                        option.value,
                                                    )
                                                }
                                            />
                                            {option.label}
                                        </label>
                                    ))}
                                </div>
                                {error('intake_source') && (
                                    <p className="mt-1.5 text-xs font-medium text-red-600">
                                        {error('intake_source')}
                                    </p>
                                )}
                            </fieldset>
                            <FormField
                                name="material_assistance"
                                label="Material assistance"
                                error={error('material_assistance')}
                            >
                                <select
                                    className="field"
                                    value={data.material_assistance}
                                    onChange={(event) =>
                                        form.setData(
                                            'material_assistance',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">None</option>
                                    {lookups.options.materials.map((option) => (
                                        <option
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                            </FormField>
                            <FormField
                                name="psychosocial_support"
                                label="Psychosocial support"
                                error={error('psychosocial_support')}
                            >
                                <select
                                    className="field"
                                    value={data.psychosocial_support}
                                    onChange={(event) =>
                                        form.setData(
                                            'psychosocial_support',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">None</option>
                                    {lookups.options.psychosocial.map(
                                        (option) => (
                                            <option
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </option>
                                        ),
                                    )}
                                </select>
                            </FormField>
                            <FormField
                                name="referral"
                                label="Referral"
                                error={error('referral')}
                                className="sm:col-span-2"
                            >
                                <input
                                    className="field"
                                    value={data.referral}
                                    onChange={(event) =>
                                        form.setData(
                                            'referral',
                                            event.target.value,
                                        )
                                    }
                                />
                            </FormField>
                        </div>
                        <fieldset className="mt-5">
                            <legend className="mb-2 text-[13px] font-medium text-zinc-800">
                                Intake records
                                <span className="text-red-600" aria-hidden>
                                    {' '}
                                    *
                                </span>
                            </legend>
                            <div className="grid gap-2 sm:grid-cols-2">
                                {lookups.options.documents.map((option) => (
                                    <label
                                        key={option.value}
                                        className="flex items-center gap-2 text-[13px] text-zinc-800"
                                    >
                                        <Checkbox
                                            checked={data.intake_record.includes(
                                                option.value,
                                            )}
                                            onCheckedChange={(checked) =>
                                                form.setData(
                                                    'intake_record',
                                                    checked === true
                                                        ? [
                                                              ...data.intake_record,
                                                              option.value,
                                                          ]
                                                        : data.intake_record.filter(
                                                              (item) =>
                                                                  item !==
                                                                  option.value,
                                                          ),
                                                )
                                            }
                                        />
                                        {option.label}
                                    </label>
                                ))}
                            </div>
                            {error('intake_record') && (
                                <p className="mt-1.5 text-xs font-medium text-red-600">
                                    {error('intake_record')}
                                </p>
                            )}
                        </fieldset>
                    </WizardSection>
                )}

                {current === 5 && (
                    <>
                        <ReviewCard
                            title="Client"
                            onEdit={() => goTo(0)}
                            icon={<User className="size-4" />}
                        >
                            <ReviewGrid
                                items={[
                                    [
                                        'Full name',
                                        personName(
                                            data.client_first_name,
                                            data.client_middle_name,
                                            data.client_last_name,
                                            data.client_suffix,
                                        ),
                                    ],
                                    [
                                        'Birth date',
                                        data.client_birthdate
                                            ? `${formatLongDate(data.client_birthdate)}${age !== null ? ` · ${age} yrs` : ''}`
                                            : '—',
                                    ],
                                    [
                                        'Sex',
                                        optionLabel(
                                            lookups.options.genders,
                                            data.client_gender,
                                        ) || '—',
                                    ],
                                    [
                                        'Civil status',
                                        optionLabel(
                                            lookups.options.civilStatuses,
                                            data.client_civil_status,
                                        ) || '—',
                                    ],
                                    [
                                        'Mobile number',
                                        data.client_contact_number
                                            ? `+63 ${formatMobile(data.client_contact_number)}`
                                            : '—',
                                    ],
                                    ['Email', textOrDash(email)],
                                    [
                                        'Relationship to beneficiary',
                                        data.client_is_beneficiary
                                            ? 'Self'
                                            : optionLabel(
                                                  lookups.options.relationships,
                                                  data.client_relationship,
                                              ) || '—',
                                    ],
                                    [
                                        'Address',
                                        [
                                            data.client_street,
                                            placeName(
                                                lookups.municipalities,
                                                data.client_municipality_id,
                                                data.client_barangay_id,
                                            ),
                                            lookups.options.province,
                                        ]
                                            .filter(Boolean)
                                            .join(', ') || '—',
                                    ],
                                    [
                                        'Occupation',
                                        textOrDash(data.client_occupation),
                                    ],
                                    [
                                        'Monthly income',
                                        displayMoney(data.client_earning),
                                    ],
                                ]}
                            />
                        </ReviewCard>
                        <ReviewCard
                            title="Beneficiary"
                            onEdit={() => goTo(1)}
                            icon={<Users className="size-4" />}
                        >
                            {data.client_is_beneficiary ? (
                                <p className="text-[13px] text-zinc-700">
                                    The client is the beneficiary.
                                </p>
                            ) : (
                                <ReviewGrid
                                    items={[
                                        [
                                            'Full name',
                                            personName(
                                                data.beneficiary_first_name,
                                                data.beneficiary_middle_name,
                                                data.beneficiary_last_name,
                                                data.beneficiary_suffix,
                                            ),
                                        ],
                                        [
                                            'Birth date',
                                            data.beneficiary_birthdate
                                                ? `${formatLongDate(data.beneficiary_birthdate)}${beneficiaryAge !== null ? ` · ${beneficiaryAge} yrs` : ''}`
                                                : '—',
                                        ],
                                        [
                                            'Sex',
                                            optionLabel(
                                                lookups.options.genders,
                                                data.beneficiary_gender,
                                            ) || '—',
                                        ],
                                        [
                                            'Civil status',
                                            optionLabel(
                                                lookups.options.civilStatuses,
                                                data.beneficiary_civil_status,
                                            ) || '—',
                                        ],
                                        [
                                            'Occupation',
                                            textOrDash(
                                                data.beneficiary_occupation,
                                            ),
                                        ],
                                        [
                                            'Contact number',
                                            data.beneficiary_contact_number
                                                ? `+63 ${formatMobile(data.beneficiary_contact_number)}`
                                                : '—',
                                        ],
                                        [
                                            'Address',
                                            data.beneficiary_same_address
                                                ? 'Same as client'
                                                : [
                                                      data.beneficiary_street,
                                                      placeName(
                                                          lookups.municipalities,
                                                          data.beneficiary_municipality_id,
                                                          data.beneficiary_barangay_id,
                                                      ),
                                                  ]
                                                      .filter(Boolean)
                                                      .join(', ') || '—',
                                        ],
                                        [
                                            'Monthly earnings',
                                            displayMoney(
                                                data.beneficiary_earnings,
                                            ),
                                        ],
                                    ]}
                                />
                            )}
                        </ReviewCard>
                        <ReviewCard
                            title="Family"
                            onEdit={() => goTo(2)}
                            icon={<Users className="size-4" />}
                        >
                            {data.family.length === 0 ? (
                                <p className="text-[13px] text-zinc-500">
                                    No household members added.
                                </p>
                            ) : (
                                <>
                                    <div className="overflow-x-auto">
                                        <table className="w-full text-[13px] whitespace-nowrap">
                                            <thead className="text-left text-[11px] tracking-wide text-zinc-500 uppercase">
                                                <tr>
                                                    {[
                                                        'Name',
                                                        'Relationship',
                                                        'Sex',
                                                        'Civil status',
                                                        'Education',
                                                        'Occupation',
                                                        'Income',
                                                    ].map((heading) => (
                                                        <th
                                                            key={heading}
                                                            className="pr-4 pb-2 font-medium"
                                                        >
                                                            {heading}
                                                        </th>
                                                    ))}
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {data.family.map(
                                                    (row, index) => (
                                                        <tr
                                                            key={`${row.name}-${index}`}
                                                            className="border-t border-zinc-100"
                                                        >
                                                            <td className="py-2.5 pr-4 font-medium text-zinc-900">
                                                                {textOrDash(
                                                                    row.name,
                                                                )}
                                                            </td>
                                                            <td className="py-2.5 pr-4 text-zinc-600">
                                                                {textOrDash(
                                                                    row.relationship,
                                                                )}
                                                            </td>
                                                            <td className="py-2.5 pr-4 text-zinc-600">
                                                                {textOrDash(
                                                                    row.gender,
                                                                )}
                                                            </td>
                                                            <td className="py-2.5 pr-4 text-zinc-600">
                                                                {textOrDash(
                                                                    row.civil_status,
                                                                )}
                                                            </td>
                                                            <td className="py-2.5 pr-4 text-zinc-600">
                                                                {row.education
                                                                    ? optionLabel(
                                                                          lookups
                                                                              .options
                                                                              .education,
                                                                          row.education,
                                                                      )
                                                                    : '—'}
                                                            </td>
                                                            <td className="py-2.5 pr-4 text-zinc-600">
                                                                {textOrDash(
                                                                    row.occupation,
                                                                )}
                                                            </td>
                                                            <td className="py-2.5 text-right text-zinc-900">
                                                                {displayMoney(
                                                                    row.income,
                                                                )}
                                                            </td>
                                                        </tr>
                                                    ),
                                                )}
                                            </tbody>
                                        </table>
                                    </div>
                                    <p className="mt-3 border-t border-zinc-100 pt-3 text-xs text-zinc-500">
                                        {data.family.length} household members ·
                                        combined monthly income{' '}
                                        <b className="font-semibold text-zinc-900">
                                            {formatPeso(
                                                familyIncome.toFixed(2),
                                            )}
                                        </b>
                                    </p>
                                </>
                            )}
                        </ReviewCard>
                        <ReviewCard
                            title="Sector & Assistance"
                            onEdit={() => goTo(3)}
                            icon={<Heart className="size-4" />}
                        >
                            <ReviewGrid
                                items={[
                                    [
                                        'Client sector',
                                        data.sub_category.length
                                            ? data.sub_category
                                                  .map((value) =>
                                                      optionLabel(
                                                          lookups.options
                                                              .sectors,
                                                          value,
                                                      ),
                                                  )
                                                  .join(', ')
                                            : '—',
                                    ],
                                    [
                                        'Type of disability',
                                        data.disability
                                            ? optionLabel(
                                                  lookups.options.disabilities,
                                                  data.disability,
                                              )
                                            : 'None',
                                    ],
                                    ['Assistance', assistance?.name ?? '—'],
                                    [
                                        'Payee',
                                        lookups.payees.find(
                                            (payee) =>
                                                payee.id === data.payee_id,
                                        )?.name ?? '—',
                                    ],
                                    ...detailKeys.map(
                                        (key) =>
                                            [
                                                detailDateLabel(
                                                    key,
                                                    assistance?.description ??
                                                        null,
                                                    lookups.options
                                                        .detailLabels[key],
                                                ),
                                                key === 'bill'
                                                    ? displayMoney(
                                                          data.details[key],
                                                      )
                                                    : textOrDash(
                                                          data.details[key],
                                                      ),
                                            ] as [string, string],
                                    ),
                                    ['Fund source', fund?.title ?? '—'],
                                    ['Reviewer', reviewer?.name ?? '—'],
                                    [
                                        'Assistance amount',
                                        displayMoney(data.assistance_amount),
                                    ],
                                ]}
                            />
                        </ReviewCard>
                        <ReviewCard
                            title="Intake info"
                            onEdit={() => goTo(4)}
                            icon={<ClipboardList className="size-4" />}
                        >
                            <ReviewGrid
                                items={[
                                    ['Intake type', typeLabel || '—'],
                                    [
                                        'Intake source',
                                        optionLabel(
                                            lookups.intakeSources,
                                            data.intake_source,
                                        ) || '—',
                                    ],
                                    [
                                        'Material assistance',
                                        data.material_assistance
                                            ? optionLabel(
                                                  lookups.options.materials,
                                                  data.material_assistance,
                                              )
                                            : 'None',
                                    ],
                                    [
                                        'Psychosocial support',
                                        data.psychosocial_support
                                            ? optionLabel(
                                                  lookups.options.psychosocial,
                                                  data.psychosocial_support,
                                              )
                                            : 'None',
                                    ],
                                    ['Referral', textOrDash(data.referral)],
                                ]}
                            />
                            <p className="mt-4 text-xs text-zinc-500">
                                Intake records attached (
                                {data.intake_record.length})
                            </p>
                            <div className="mt-1.5 flex flex-wrap gap-1.5">
                                {data.intake_record.length === 0 ? (
                                    <span className="text-[13px] text-zinc-500">
                                        —
                                    </span>
                                ) : (
                                    data.intake_record.map((value) => (
                                        <span
                                            key={value}
                                            className="rounded-md border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-xs font-medium text-zinc-700"
                                        >
                                            {optionLabel(
                                                lookups.options.documents,
                                                value,
                                            )}
                                        </span>
                                    ))
                                )}
                            </div>
                        </ReviewCard>
                        <WizardSection
                            icon={<ClipboardList className="size-4" />}
                            title="Assessment"
                            description="Generated from the assistance template."
                        >
                            <p className="text-[13px] leading-6 text-zinc-700">
                                {assessment ||
                                    'Choose an assistance to preview the assessment text.'}
                            </p>
                        </WizardSection>
                        <section className="card p-5">
                            <h2 className="flex items-center gap-2 text-sm font-semibold text-zinc-900">
                                <Shield className="size-4 text-zinc-500" />
                                Consent and confirmation
                            </h2>
                            <div className="mt-4 space-y-3">
                                <label
                                    className={cn(
                                        'flex cursor-pointer items-start gap-3 rounded-xl border p-4',
                                        data.privacy_consent
                                            ? 'border-zinc-900 bg-zinc-50 ring-1 ring-zinc-900'
                                            : 'border-zinc-200',
                                    )}
                                >
                                    <Checkbox
                                        checked={data.privacy_consent}
                                        onCheckedChange={(checked) => {
                                            clearError('privacy_consent');
                                            form.setData(
                                                'privacy_consent',
                                                checked === true,
                                            );
                                        }}
                                        aria-invalid={
                                            !!error('privacy_consent')
                                        }
                                    />
                                    <span>
                                        <span className="block text-[13px] font-semibold text-zinc-900">
                                            The client gave data privacy consent
                                            <span
                                                className="text-red-600"
                                                aria-hidden
                                            >
                                                {' '}
                                                *
                                            </span>
                                        </span>
                                        <span className="mt-0.5 block text-xs leading-5 text-zinc-500">
                                            I informed the client why their
                                            personal data is collected, how it
                                            is used and stored, and they agreed
                                            to its processing under the Data
                                            Privacy Act of 2012 (RA 10173).
                                        </span>
                                        {error('privacy_consent') && (
                                            <span className="mt-1 block text-xs font-medium text-red-600">
                                                {error('privacy_consent')}
                                            </span>
                                        )}
                                    </span>
                                </label>
                                <label className="flex cursor-pointer items-start gap-3 rounded-xl border border-zinc-200 p-4">
                                    <Checkbox
                                        checked={data.information_confirmed}
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                'information_confirmed',
                                                checked === true,
                                            )
                                        }
                                    />
                                    <span>
                                        <span className="block text-[13px] font-semibold text-zinc-900">
                                            The information above is accurate
                                            and complete
                                        </span>
                                        <span className="mt-0.5 block text-xs text-zinc-500">
                                            Recorded with this intake when you
                                            submit.
                                        </span>
                                    </span>
                                </label>
                            </div>
                        </section>
                    </>
                )}
            </Wizard>
        </>
    );
}

function TextField({
    name,
    label,
    value,
    error,
    required,
    className,
    onChange,
}: {
    name: string;
    label: string;
    value: string;
    error?: string;
    required?: boolean;
    className?: string;
    onChange: (value: string) => void;
}) {
    return (
        <FormField
            name={name}
            label={label}
            required={required}
            error={error}
            className={className}
        >
            <input
                className="field"
                value={value}
                onChange={(event) => onChange(event.target.value)}
            />
        </FormField>
    );
}

function DetailField({
    detailKey,
    description,
    label,
    value,
    error,
    onChange,
}: {
    detailKey: DetailKey;
    description: string | null;
    label: string;
    value: string;
    error?: string;
    onChange: (value: string) => void;
}) {
    const fieldLabel = detailDateLabel(detailKey, description, label);

    if (detailKey === 'bill') {
        return (
            <FormField
                name={`details.${detailKey}`}
                label={fieldLabel}
                required
                error={error}
            >
                <MoneyInput
                    value={value}
                    invalid={!!error}
                    onChange={onChange}
                />
            </FormField>
        );
    }

    return (
        <FormField
            name={`details.${detailKey}`}
            label={fieldLabel}
            required
            error={error}
        >
            <input
                className="field"
                type={
                    detailKey === 'date' || detailKey === 'to'
                        ? 'date'
                        : detailKey === 'time'
                          ? 'time'
                          : 'text'
                }
                value={value}
                onChange={(event) => onChange(event.target.value)}
            />
        </FormField>
    );
}

function detailDateLabel(
    key: DetailKey,
    description: string | null,
    fallback: string,
): string {
    if (
        key === 'date' &&
        (description === 'burial' || description === 'fire')
    ) {
        return 'Date of incident';
    }

    if (key === 'date' && description === 'disaster') {
        return 'Date of disaster';
    }

    return fallback;
}

function updateFamily(
    form: {
        setData: (key: 'family', value: IntakeForm['family']) => void;
        data: IntakeForm;
    },
    index: number,
    key: keyof IntakeForm['family'][number],
    value: string,
): void {
    form.setData(
        'family',
        form.data.family.map((row, rowIndex) =>
            rowIndex === index ? { ...row, [key]: value } : row,
        ),
    );
}

function ReviewCard({
    title,
    icon,
    onEdit,
    children,
}: {
    title: string;
    icon: ReactNode;
    onEdit: () => void;
    children: ReactNode;
}) {
    return (
        <section className="card">
            <div className="flex items-center gap-3 border-b border-zinc-100 px-5 py-3.5">
                <span className="grid size-8 place-items-center rounded-lg border border-zinc-200 text-zinc-600">
                    {icon}
                </span>
                <h2 className="text-sm font-semibold text-zinc-900">{title}</h2>
                <span className="ml-2 inline-flex items-center gap-1 text-xs text-emerald-700">
                    <Check className="size-3.5" />
                    Complete
                </span>
                <button
                    type="button"
                    className="ml-auto inline-flex items-center gap-1 rounded-md px-2 py-1 text-[13px] text-zinc-600 hover:bg-zinc-50"
                    onClick={onEdit}
                >
                    <Pencil className="size-3.5" />
                    Edit
                </button>
            </div>
            <div className="p-5">{children}</div>
        </section>
    );
}

function ReviewGrid({ items }: { items: [string, string][] }) {
    return (
        <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
            {items.map(([label, value]) => (
                <div
                    key={label}
                    className={
                        label === 'Address' || label === 'Full name'
                            ? 'sm:col-span-2'
                            : undefined
                    }
                >
                    <dt className="text-xs text-zinc-500">{label}</dt>
                    <dd className="mt-1 text-[13px] font-medium text-zinc-900">
                        {value}
                    </dd>
                </div>
            ))}
        </dl>
    );
}

function ClientSidebar({
    data,
    lookups,
    status,
    current,
    localErrors,
    serverErrors,
}: {
    data: IntakeForm;
    lookups: IntakeLookups;
    status: StatusName;
    current: number;
    localErrors: Record<string, string>;
    serverErrors: Record<string, string>;
}) {
    const address = [
        data.client_street,
        placeName(
            lookups.municipalities,
            data.client_municipality_id,
            data.client_barangay_id,
        ),
    ]
        .filter(Boolean)
        .join(', ');
    const mobileOk = mobileDigits(data.client_contact_number).length === 10;
    const clientErrors = Object.keys({
        ...serverErrors,
        ...localErrors,
    }).filter((key) => stepForError(key) === 0).length;

    return (
        <aside
            className="space-y-4 lg:sticky lg:top-6"
            aria-label="Intake summary"
        >
            <div className="card p-5">
                <div className="flex items-center justify-between">
                    <p className="text-[11px] font-medium tracking-[.08em] text-zinc-400 uppercase">
                        Intake summary
                    </p>
                    <StatusBadge status={status} />
                </div>
                <div className="mt-4 flex items-center gap-3">
                    <span className="grid size-11 place-items-center rounded-full bg-zinc-900 text-sm font-semibold text-white">
                        {initials(
                            data.client_first_name,
                            data.client_last_name,
                        )}
                    </span>
                    <div className="min-w-0">
                        <p className="truncate text-[15px] font-semibold text-zinc-950">
                            {personName(
                                data.client_first_name,
                                data.client_middle_name,
                                data.client_last_name,
                                data.client_suffix,
                            )}
                        </p>
                        <p className="text-xs text-zinc-500">
                            {[
                                optionLabel(
                                    lookups.options.genders,
                                    data.client_gender,
                                ),
                                ageFrom(data.client_birthdate)?.toString(),
                                optionLabel(
                                    lookups.options.civilStatuses,
                                    data.client_civil_status,
                                ),
                            ]
                                .filter(Boolean)
                                .join(' · ') || 'Client details'}
                        </p>
                    </div>
                </div>
                <dl className="mt-4 space-y-2.5 border-t border-zinc-100 pt-4 text-[13px]">
                    <div className="flex gap-2.5 text-zinc-700">
                        <MapPin className="mt-0.5 size-4 text-zinc-400" />
                        <dd>{address || 'Address not set'}</dd>
                    </div>
                    <div
                        className={cn(
                            'flex gap-2.5',
                            mobileOk ? 'text-zinc-700' : 'text-red-600',
                        )}
                    >
                        <User className="mt-0.5 size-4 text-zinc-400" />
                        <dd>
                            {mobileOk
                                ? `+63 ${formatMobile(data.client_contact_number)}`
                                : 'Mobile number incomplete'}
                        </dd>
                    </div>
                    <div className="flex gap-2.5 text-zinc-700">
                        <Briefcase className="mt-0.5 size-4 text-zinc-400" />
                        <dd>
                            {data.client_occupation || 'Occupation'} ·{' '}
                            {data.client_earning
                                ? `${displayMoney(data.client_earning)}/mo`
                                : '—'}
                        </dd>
                    </div>
                    <div className="flex gap-2.5 text-zinc-700">
                        <Users className="mt-0.5 size-4 text-zinc-400" />
                        <dd>
                            {data.client_is_beneficiary
                                ? 'The client is the beneficiary'
                                : `For someone else · ${optionLabel(lookups.options.relationships, data.client_relationship) || 'Relationship'}`}
                        </dd>
                    </div>
                </dl>
            </div>
            <div className="card p-5">
                <div className="flex items-center justify-between">
                    <p className="text-[13px] font-semibold text-zinc-900">
                        Progress
                    </p>
                    <p className="text-xs text-zinc-500">
                        {current + 1} of 6 steps
                    </p>
                </div>
                <div
                    className="mt-3 h-1.5 overflow-hidden rounded-full bg-zinc-100"
                    role="progressbar"
                    aria-valuenow={current + 1}
                    aria-valuemin={1}
                    aria-valuemax={6}
                    aria-label="Form progress"
                >
                    <div
                        className="h-full rounded-full bg-zinc-900"
                        style={{ width: `${((current + 1) / 6) * 100}%` }}
                    />
                </div>
                <ul className="mt-4 space-y-2.5 text-[13px]">
                    {WIZARD_STEPS.map((item, index) => (
                        <li key={item.id} className="flex items-center gap-2.5">
                            <span
                                className={cn(
                                    'grid size-5 place-items-center rounded-full border',
                                    index === current
                                        ? 'border-zinc-900 bg-zinc-900 text-white'
                                        : 'border-zinc-300',
                                )}
                            >
                                {index === 0 && clientErrors > 0 ? (
                                    <CircleAlert className="size-3 text-red-600" />
                                ) : null}
                            </span>
                            <span
                                className={cn(
                                    'flex-1',
                                    index === current
                                        ? 'font-medium text-zinc-900'
                                        : 'text-zinc-600',
                                )}
                            >
                                {item.label}
                            </span>
                            {index === 0 && clientErrors > 0 && (
                                <span className="text-xs text-red-600">
                                    {clientErrors} to fix
                                </span>
                            )}
                            {item.id === 'family' && (
                                <span className="text-xs text-zinc-400">
                                    Optional
                                </span>
                            )}
                        </li>
                    ))}
                </ul>
            </div>
            <div className="rounded-xl border border-zinc-200 bg-white/60 p-4 text-xs text-zinc-500">
                <p className="flex items-center gap-2 font-medium text-zinc-700">
                    Shortcuts
                </p>
                <p className="mt-2 flex justify-between">
                    <span>Next step</span>
                    <kbd className="rounded border border-zinc-200 bg-white px-1.5 font-sans text-[10.5px]">
                        Ctrl ↵
                    </kbd>
                </p>
                <p className="mt-1.5 flex justify-between">
                    <span>Save draft</span>
                    <kbd className="rounded border border-zinc-200 bg-white px-1.5 font-sans text-[10.5px]">
                        Ctrl S
                    </kbd>
                </p>
                <p className="mt-3 flex gap-2 border-t border-zinc-200 pt-3">
                    <Shield className="size-4 shrink-0 text-zinc-400" />
                    <span>
                        Personal data is protected under the Data Privacy Act of
                        2012 (RA 10173). Contact details and birth date are
                        stored encrypted.
                    </span>
                </p>
            </div>
        </aside>
    );
}

function ReviewSidebar({
    data,
    lookups,
    status,
    typeLabel,
    fundTitle,
    assistanceName,
    reviewerName,
    onView,
}: {
    data: IntakeForm;
    lookups: IntakeLookups;
    status: StatusName;
    typeLabel: string;
    fundTitle?: string;
    assistanceName?: string;
    reviewerName?: string;
    onView: (index: number) => void;
}) {
    return (
        <aside
            className="space-y-4 lg:sticky lg:top-6"
            aria-label="Submission summary"
        >
            <div className="card p-5">
                <div className="flex items-center justify-between">
                    <p className="text-[11px] font-medium tracking-[.08em] text-zinc-400 uppercase">
                        Ready to submit
                    </p>
                    <StatusBadge status={status} />
                </div>
                <p className="mt-3 text-xs text-zinc-500">Assistance amount</p>
                <p className="text-[26px] font-semibold tracking-tight text-zinc-950">
                    {displayMoney(data.assistance_amount)}
                </p>
                <p className="mt-0.5 text-xs text-zinc-500">
                    {[typeLabel, assistanceName, fundTitle]
                        .filter(Boolean)
                        .join(' · ') || 'Type, assistance, and fund source'}
                </p>
                <ul className="mt-4 space-y-2.5 border-t border-zinc-100 pt-4 text-[13px]">
                    {WIZARD_STEPS.slice(0, 5).map((item, index) => (
                        <li key={item.id} className="flex items-center gap-2.5">
                            <span className="grid size-5 place-items-center rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">
                                <Check className="size-3" />
                            </span>
                            <span className="flex-1 text-zinc-800">
                                {item.label}
                            </span>
                            <button
                                type="button"
                                className="text-xs text-zinc-500 hover:text-zinc-900"
                                onClick={() => onView(index)}
                            >
                                View
                            </button>
                        </li>
                    ))}
                </ul>
            </div>
            <div className="card p-5 text-[13px]">
                <p className="font-semibold text-zinc-900">What happens next</p>
                <ol className="mt-3 space-y-3 text-zinc-600">
                    <li className="flex gap-3">
                        <span className="grid size-5 shrink-0 place-items-center rounded-full bg-zinc-100 text-[11px] font-semibold text-zinc-600">
                            1
                        </span>
                        <span>
                            Status changes to{' '}
                            <StatusBadge status="For review" /> and a control
                            number is assigned.
                        </span>
                    </li>
                    <li className="flex gap-3">
                        <span className="grid size-5 shrink-0 place-items-center rounded-full bg-zinc-100 text-[11px] font-semibold text-zinc-600">
                            2
                        </span>
                        <span>
                            {reviewerName ?? 'A reviewer'} can approve or return
                            it.
                        </span>
                    </li>
                    <li className="flex gap-3">
                        <span className="grid size-5 shrink-0 place-items-center rounded-full bg-zinc-100 text-[11px] font-semibold text-zinc-600">
                            3
                        </span>
                        <span>
                            You can’t edit it while it’s in review unless it’s
                            returned.
                        </span>
                    </li>
                </ol>
                <p className="mt-3 text-xs text-zinc-500">
                    {lookups.options.province}
                </p>
            </div>
        </aside>
    );
}
