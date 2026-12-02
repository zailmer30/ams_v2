import { router, useForm } from '@inertiajs/react';
import { Banknote } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { AccountStatus } from '@/components/account-status';
import { FormField } from '@/components/form-field';
import {
    LookupConfirmDialog,
    LookupFormDialog,
    LookupRowMenu,
} from '@/components/lookup-dialog';
import { LookupScreen, type LookupFilters } from '@/components/lookup-screen';
import { useCan } from '@/lib/can';
import { readError } from '@/lib/form-errors';
import { formatPeso } from '@/lib/money';
import type { LaravelPaginator } from '@/lib/paginator';
import { compactQuery } from '@/lib/table-query';
import {
    deactivate,
    index,
    reactivate,
    store,
    update,
} from '@/routes/fund-sources';

type FundSourceRow = {
    id: string;
    title: string;
    code: string;
    is_active: boolean;
    in_use: boolean;
};

type Totals = {
    year: number;
    items: { id: string; name: string; code: string; amount: string }[];
    total: string;
};

type FundSourcesPageProps = {
    fundSources: LaravelPaginator<FundSourceRow>;
    filters: LookupFilters;
    years: number[];
    totalsCaption: string;
    totals: Totals;
};

export default function FundSourcesIndex({
    fundSources,
    filters,
    years,
    totalsCaption,
    totals,
}: FundSourcesPageProps) {
    const can = useCan();
    const canView = can('fund_sources.view');
    const canManage = can('fund_sources.manage');
    const [editing, setEditing] = useState<FundSourceRow | 'create' | null>(
        null,
    );
    const [pending, setPending] = useState<FundSourceRow | null>(null);
    const [acting, setActing] = useState(false);
    const form = useForm({ title: '', code: '' });

    function openCreate(): void {
        form.reset();
        form.clearErrors();
        setEditing('create');
    }

    function openEdit(row: FundSourceRow): void {
        form.setData({ title: row.title, code: row.code });
        form.clearErrors();
        setEditing(row);
    }

    function submitForm(): void {
        if (!canManage || editing === null) {
            return;
        }

        const options = {
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        };

        if (editing === 'create') {
            form.post(store.url(), options);

            return;
        }

        form.put(update.url(editing.id), options);
    }

    function submitAccess(row: FundSourceRow): void {
        const url = row.is_active
            ? deactivate.url(row.id)
            : reactivate.url(row.id);

        router.post(
            url,
            {},
            {
                preserveScroll: true,
                onStart: () => setActing(true),
                onFinish: () => setActing(false),
                onSuccess: () => setPending(null),
                onError: (errors) => {
                    toast.error(
                        readError(errors, 'fund_source') ??
                            'This fund source could not be updated.',
                    );
                },
            },
        );
    }

    function changeYear(year: string): void {
        router.get(index.url(), compactQuery({ ...filters, year }), {
            preserveScroll: true,
            preserveState: true,
            only: ['totals', 'years', 'filters'],
        });
    }

    return (
        <>
            <LookupScreen
                title="Fund Sources"
                subtitle="Yearly totals for the selected year."
                crumbs={[
                    { title: 'Records', href: index() },
                    { title: 'Fund Sources', href: index() },
                ]}
                icon={Banknote}
                resource="fundSources"
                rows={fundSources}
                filters={filters}
                canView={canView}
                canManage={canManage}
                newLabel="New fund source"
                onCreate={openCreate}
                searchPlaceholder="Search title or code"
                searchLabel="Search fund sources by title or code"
                emptyDescription="Add a fund source to track approved and released amounts."
                preserveOnClear={['year']}
                getRowLabel={(row) => row.title}
                before={
                    <section className="card p-4">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <h2 className="text-[15px] font-semibold text-zinc-950">
                                    Yearly totals
                                </h2>
                                <p className="mt-1 text-[13px] text-zinc-500">
                                    {totalsCaption}
                                </p>
                            </div>
                            <label className="flex items-center gap-2 text-[13px] text-zinc-600">
                                <span className="shrink-0">Year</span>
                                <select
                                    className="field h-9 w-full px-2 text-[13px] sm:w-28"
                                    value={String(filters.year ?? totals.year)}
                                    aria-label="Year"
                                    onChange={(event) =>
                                        changeYear(event.target.value)
                                    }
                                >
                                    {years.map((year) => (
                                        <option key={year} value={year}>
                                            {year}
                                        </option>
                                    ))}
                                </select>
                            </label>
                        </div>
                        {totals.items.length === 0 ? (
                            <p className="mt-4 text-[13px] text-zinc-500">
                                No fund sources for this year.
                            </p>
                        ) : (
                            <ul className="mt-4 divide-y divide-zinc-100">
                                {totals.items.map((item) => (
                                    <li
                                        key={item.id}
                                        className="flex items-baseline justify-between gap-3 py-2 text-[13px]"
                                    >
                                        <span className="min-w-0">
                                            <span className="font-medium text-zinc-900">
                                                {item.name}
                                            </span>
                                            <span className="ml-2 text-zinc-500">
                                                {item.code}
                                            </span>
                                        </span>
                                        <span className="shrink-0 text-zinc-800 tabular-nums">
                                            {formatPeso(item.amount)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <div className="mt-2 flex items-baseline justify-between gap-3 border-t border-zinc-200 pt-3 text-[13px]">
                            <span className="font-medium text-zinc-800">
                                Year total
                            </span>
                            <span className="font-semibold text-zinc-950 tabular-nums">
                                {formatPeso(totals.total)}
                            </span>
                        </div>
                    </section>
                }
                columns={[
                    {
                        id: 'title',
                        header: 'Title',
                        sortable: true,
                        cell: (row) => (
                            <span className="font-medium text-zinc-950">
                                {row.title}
                            </span>
                        ),
                    },
                    {
                        id: 'code',
                        header: 'Code',
                        sortable: true,
                        cell: (row) => (
                            <span className="text-zinc-700">{row.code}</span>
                        ),
                    },
                    {
                        id: 'status',
                        header: 'Status',
                        cell: (row) => <AccountStatus active={row.is_active} />,
                    },
                    {
                        id: 'actions',
                        header: 'Actions',
                        className: 'w-16 text-right',
                        cell: (row) =>
                            canManage ? (
                                <LookupRowMenu
                                    label={row.title}
                                    active={row.is_active}
                                    onEdit={() => openEdit(row)}
                                    onDeactivate={() => setPending(row)}
                                    onReactivate={() => setPending(row)}
                                />
                            ) : (
                                <span className="text-zinc-400">—</span>
                            ),
                    },
                ]}
            />
            <LookupFormDialog
                open={editing !== null}
                title={
                    editing === 'create'
                        ? 'New fund source'
                        : 'Edit fund source'
                }
                description="Title and code must be unique."
                submitLabel={editing === 'create' ? 'Create' : 'Save'}
                processing={form.processing}
                onClose={() => {
                    if (!form.processing) {
                        setEditing(null);
                    }
                }}
                onSubmit={submitForm}
            >
                <FormField
                    name="title"
                    label="Title"
                    required
                    error={form.errors.title}
                >
                    <input
                        className="field"
                        value={form.data.title}
                        maxLength={255}
                        onChange={(event) =>
                            form.setData('title', event.target.value)
                        }
                    />
                </FormField>
                <FormField
                    name="code"
                    label="Code"
                    required
                    error={form.errors.code}
                >
                    <input
                        className="field"
                        value={form.data.code}
                        maxLength={32}
                        onChange={(event) =>
                            form.setData('code', event.target.value)
                        }
                    />
                </FormField>
            </LookupFormDialog>
            <LookupConfirmDialog
                open={pending !== null}
                title={
                    pending?.is_active
                        ? `Deactivate ${pending.title}?`
                        : `Reactivate ${pending?.title ?? 'this fund source'}?`
                }
                description={
                    pending?.is_active
                        ? pending.in_use
                            ? 'Intakes use this fund source, so it will be marked inactive and kept.'
                            : 'Nothing uses this fund source, so it will be removed.'
                        : 'It will show as active again.'
                }
                confirmLabel={pending?.is_active ? 'Deactivate' : 'Reactivate'}
                destructive={pending?.is_active === true}
                acting={acting}
                onClose={() => setPending(null)}
                onConfirm={() => {
                    if (pending) {
                        submitAccess(pending);
                    }
                }}
            />
        </>
    );
}

FundSourcesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Fund Sources',
            href: index(),
        },
    ],
};
