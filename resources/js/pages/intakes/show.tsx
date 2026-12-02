import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { FlashStatus } from '@/components/flash-status';
import { IntakeActions } from '@/components/intake-actions';
import { PageHeader } from '@/components/page-header';
import type { ReportDocumentOption } from '@/components/report-menu';
import {
    ReturnIntakeDialog,
    type ReturnIntakeTarget,
} from '@/components/return-intake-dialog';
import { StatusBadge, type StatusName } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { formatPeso } from '@/lib/money';
import { index, show } from '@/routes/intakes';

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

type HistoryEntry = {
    id: string;
    from_status: string | null;
    to_status: string;
    actor: string;
    remark: string | null;
    created_at: string;
};

type IntakeSummary = {
    id: string;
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
    return_remark: string | null;
    history: HistoryEntry[];
    documents: ReportDocumentOption[];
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
    const title = intake.control_number ?? 'Intake';
    const [returning, setReturning] = useState(false);
    const target: ReturnIntakeTarget = {
        id: intake.id,
        client_name: intake.client_name,
        control_number: intake.control_number,
        amount: intake.assistance_amount,
        type: intake.intake_type,
    };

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
                    <div className="flex flex-wrap items-center gap-2">
                        <StatusBadge status={asStatus(intake.status)} />
                        <IntakeActions
                            intake={{
                                id: intake.id,
                                status: intake.status,
                                remark: intake.return_remark,
                                documents: intake.documents,
                            }}
                            showView={false}
                            toIndexOnDelete
                            onReturn={() => setReturning(true)}
                        />
                        <Button variant="ghost" asChild>
                            <Link href={index.url()}>Back</Link>
                        </Button>
                    </div>
                }
            />
            <div className="space-y-5 px-4 py-6 lg:px-8">
                <FlashStatus />
                {intake.return_remark && (
                    <p
                        role="status"
                        className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[13px] text-red-700"
                    >
                        <span className="font-medium">Returned. </span>
                        {intake.return_remark}
                    </p>
                )}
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
                        Status history
                    </h2>
                    {intake.history.length === 0 ? (
                        <p className="mt-3 text-[13px] text-zinc-500">
                            No status changes yet.
                        </p>
                    ) : (
                        <ol className="mt-4 space-y-4 border-l border-zinc-200 pl-4">
                            {intake.history.map((entry) => (
                                <li key={entry.id} className="relative">
                                    <span
                                        className="absolute top-1.5 -left-[21px] size-2 rounded-full bg-zinc-400"
                                        aria-hidden
                                    />
                                    <p className="text-[13px] font-medium text-zinc-900">
                                        {entry.from_status
                                            ? `${entry.from_status} → ${entry.to_status}`
                                            : entry.to_status}
                                    </p>
                                    <p className="text-[12px] text-zinc-500">
                                        {entry.actor}
                                        {entry.created_at
                                            ? ` · ${entry.created_at}`
                                            : ''}
                                    </p>
                                    {entry.remark && (
                                        <p className="mt-1 text-[13px] text-zinc-700">
                                            {entry.remark}
                                        </p>
                                    )}
                                </li>
                            ))}
                        </ol>
                    )}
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
            <ReturnIntakeDialog
                intake={target}
                open={returning}
                onOpenChange={setReturning}
            />
        </>
    );
}
