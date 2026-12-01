import { Head, Link } from '@inertiajs/react';
import { FlashStatus } from '@/components/flash-status';
import { PageHeader } from '@/components/page-header';
import { StatusBadge, type StatusName } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
import { formatPeso } from '@/lib/money';
import { edit, index, show } from '@/routes/intakes';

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

type IntakeSummary = {
    id: number;
    control_number: string | null;
    status: string;
    client_name: string;
    beneficiary_name: string | null;
    client_is_beneficiary: boolean;
    assistance_amount: string | null;
    intake_type: string | null;
    intake_source: string | null;
    assistance: string | null;
    fund_source: string | null;
    payee: string | null;
    assessment: string;
    editable: boolean;
};

function Fact({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-xs text-zinc-500">{label}</dt>
            <dd className="mt-1 text-[13px] font-medium text-zinc-900">
                {value}
            </dd>
        </div>
    );
}

export default function IntakeShow({ intake }: { intake: IntakeSummary }) {
    const can = useCan();
    const title = intake.control_number ?? 'Intake';

    return (
        <>
            <Head title={title} />
            <PageHeader
                title={title}
                subtitle={
                    intake.control_number
                        ? 'Submitted intake'
                        : 'Control number is assigned when the intake is submitted.'
                }
                crumbs={[
                    { title: 'General Intakes', href: index() },
                    { title, href: show.url(intake.id) },
                ]}
                actions={
                    <div className="flex items-center gap-2">
                        <StatusBadge status={asStatus(intake.status)} />
                        {intake.editable && can('intakes.edit') && (
                            <Button variant="outline" asChild>
                                <Link href={edit.url(intake.id)}>Edit</Link>
                            </Button>
                        )}
                        <Button variant="ghost" asChild>
                            <Link href={index.url()}>Back</Link>
                        </Button>
                    </div>
                }
            />
            <div className="space-y-5 px-4 py-6 lg:px-8">
                <FlashStatus />
                <section className="card p-5">
                    <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
                        <Fact label="Client" value={intake.client_name} />
                        <Fact
                            label="Beneficiary"
                            value={
                                intake.client_is_beneficiary
                                    ? 'Same as client'
                                    : (intake.beneficiary_name ?? '—')
                            }
                        />
                        <Fact
                            label="Assistance amount"
                            value={
                                intake.assistance_amount
                                    ? formatPeso(intake.assistance_amount)
                                    : '—'
                            }
                        />
                        <Fact
                            label="Intake type"
                            value={intake.intake_type ?? '—'}
                        />
                        <Fact
                            label="Intake source"
                            value={intake.intake_source ?? '—'}
                        />
                        <Fact
                            label="Assistance"
                            value={intake.assistance ?? '—'}
                        />
                        <Fact
                            label="Fund source"
                            value={intake.fund_source ?? '—'}
                        />
                        <Fact label="Payee" value={intake.payee ?? '—'} />
                    </dl>
                </section>
                <section className="card p-5">
                    <h2 className="text-sm font-semibold text-zinc-900">
                        Assessment
                    </h2>
                    <p className="mt-3 text-[13px] leading-6 text-zinc-700">
                        {intake.assessment ||
                            'No assessment text yet. It appears after an assistance with a template is saved.'}
                    </p>
                </section>
            </div>
        </>
    );
}
