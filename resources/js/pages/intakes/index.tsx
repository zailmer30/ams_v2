import { Head, Link, router, usePage } from '@inertiajs/react';
import { Download, FileUser, Plus, X } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';
import { toast } from 'sonner';
import { DataTable, useServerLoading } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { FlashStatus } from '@/components/flash-status';
import { IntakeActions } from '@/components/intake-actions';
import { PageHeader } from '@/components/page-header';
import { PrintSoonButton } from '@/components/print-soon';
import {
    ReturnIntakeDialog,
    type ReturnIntakeTarget,
} from '@/components/return-intake-dialog';
import { StatusBadge, type StatusName } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useCan } from '@/lib/can';
import { readError } from '@/lib/form-errors';
import { formatPeso } from '@/lib/money';
import { paginatorMeta, type LaravelPaginator } from '@/lib/paginator';
import {
    clearedTableQuery,
    hasActiveTableFilters,
    tableSortFromFilters,
    type TableQuery,
} from '@/lib/table-query';
import { visitTable } from '@/lib/table-visit';
import { cn } from '@/lib/utils';
import {
    bulkApprove,
    bulkDestroy,
    create,
    exportMethod,
    show,
} from '@/routes/intakes';

const RELOAD = ['intakes', 'filters', 'tabCounts'] as const;

const STATUSES: readonly StatusName[] = [
    'Draft',
    'For review',
    'Approved',
    'Released',
    'Returned',
];

const TABS = [
    { key: '', label: 'All', count: 'all' },
    { key: 'draft', label: 'Draft', count: 'draft' },
    { key: 'for_review', label: 'For review', count: 'for_review' },
    { key: 'approved', label: 'Approved', count: 'approved' },
    { key: 'released', label: 'Released', count: 'released' },
    { key: 'returned', label: 'Returned', count: 'returned' },
] as const;

type IntakeRow = {
    id: number;
    control_number: string | null;
    client_name: string;
    client_place: string | null;
    beneficiary_name: string;
    assistance: string | null;
    amount: string | null;
    type: string | null;
    status: string;
    encoded_at: string;
    remark: string | null;
};

type Filters = {
    search: string;
    status: string;
    type: string;
    municipality_id: string;
    fund_source_id: string;
    date_from: string;
    date_to: string;
    per_page: number;
    sort: string;
    direction: string;
};

type TabCounts = {
    all: number;
    draft: number;
    for_review: number;
    approved: number;
    released: number;
    returned: number;
};

type Option = { value: string; label: string };
type Named = { id: number; name: string };
type Fund = { id: number; title: string };

type PageProps = {
    intakes: LaravelPaginator<IntakeRow>;
    tabCounts: TabCounts;
    filters: Filters;
    options: {
        types: Option[];
        municipalities: Named[];
        fund_sources: Fund[];
    };
};

function asStatus(value: string): StatusName {
    return STATUSES.find((status) => status === value) ?? 'Draft';
}

function initials(name: string): string {
    const parts = name.split(' ').filter((part) => part !== '');
    const first = parts[0]?.[0] ?? '';
    const last = parts.length > 1 ? (parts[parts.length - 1]?.[0] ?? '') : '';

    return (first + last).toUpperCase() || '?';
}

function exportHref(filters: Filters, ids: number[] = []): string {
    const query: Record<string, string | number[]> = {};
    const keys = [
        'search',
        'status',
        'type',
        'municipality_id',
        'fund_source_id',
        'date_from',
        'date_to',
        'sort',
        'direction',
    ] as const;

    for (const key of keys) {
        if (filters[key] !== '') {
            query[key] = filters[key];
        }
    }

    if (ids.length > 0) {
        query.ids = ids;
    }

    return exportMethod.url({ query });
}

function useListLoadError(): [boolean, () => void] {
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        const stopHttp = router.on('httpException', (event) => {
            if (event.detail.response.status >= 500) {
                setFailed(true);
            }
        });
        const stopNetwork = router.on('networkError', () => setFailed(true));
        const stopSuccess = router.on('success', () => setFailed(false));

        return () => {
            stopHttp();
            stopNetwork();
            stopSuccess();
        };
    }, []);

    return [failed, () => setFailed(false)];
}

export default function IntakesIndex({
    intakes,
    tabCounts,
    filters,
    options,
}: PageProps) {
    const can = useCan();
    const page = usePage();
    const loading = useServerLoading();
    const [loadError, clearLoadError] = useListLoadError();
    const [selected, setSelected] = useState<number[]>([]);
    const [returning, setReturning] = useState<ReturnIntakeTarget | null>(null);
    const filtering = hasActiveTableFilters(filters);
    const pageKey = intakes.data.map((row) => row.id).join(',');

    useEffect(() => {
        setSelected([]);
    }, [pageKey]);

    function visit(patch: TableQuery): void {
        visitTable(page.url, filters, patch, 'intakes', RELOAD);
    }

    if (!can('intakes.view')) {
        return (
            <>
                <Head title="General Intakes" />
                <PageHeader title="General Intakes" />
                <div className="px-4 py-6 lg:px-8">
                    <div className="card">
                        <EmptyState
                            icon={FileUser}
                            title="No access"
                            description="You don't have permission to view intakes."
                        />
                    </div>
                </div>
            </>
        );
    }

    const selectedRows = intakes.data.filter((row) =>
        selected.includes(row.id),
    );
    const selectionKnown = selectedRows.length === selected.length;
    const canBulkApprove =
        selectionKnown &&
        selectedRows.length > 0 &&
        selectedRows.every((row) => row.status === 'For review');

    return (
        <>
            <Head title="General Intakes" />
            <PageHeader
                title="General Intakes"
                subtitle="Every assistance request encoded by the office, newest first."
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {can('intakes.export') && (
                            <>
                                <span className="text-[11px] text-zinc-500">
                                    Includes personal data
                                </span>
                                <Button variant="outline" asChild>
                                    <a
                                        href={exportHref(filters)}
                                        title="Exports hold personal data under the Data Privacy Act."
                                    >
                                        <Download />
                                        Export
                                    </a>
                                </Button>
                            </>
                        )}
                        {can('intakes.create') && (
                            <Button asChild>
                                <Link href={create.url()}>
                                    <Plus />
                                    New intake
                                </Link>
                            </Button>
                        )}
                    </div>
                }
            />
            <div className="space-y-4 px-4 py-6 lg:px-8">
                <FlashStatus className="space-y-2" />
                <DataTable
                    caption="General intakes"
                    resource="intakes"
                    query={filters}
                    only={RELOAD}
                    rows={intakes.data}
                    meta={paginatorMeta(intakes)}
                    sort={tableSortFromFilters(filters)}
                    loading={loading}
                    getRowLabel={(row) => row.client_name}
                    selected={selected}
                    onSelectedChange={(ids) =>
                        setSelected(ids.map((id) => Number(id)))
                    }
                    onDelete={(ids) =>
                        router.delete(bulkDestroy.url(), {
                            data: { ids },
                            preserveScroll: true,
                            onSuccess: () => setSelected([]),
                            onError: (errors) => {
                                toast.error(
                                    readError(errors, 'ids') ??
                                        'These drafts could not be deleted.',
                                );
                            },
                        })
                    }
                    bulkActions={
                        <>
                            {can('intakes.approve') && (
                                <BulkApprove
                                    disabled={!canBulkApprove}
                                    onClick={() =>
                                        router.post(
                                            bulkApprove.url(),
                                            { ids: selected },
                                            {
                                                preserveScroll: true,
                                                onSuccess: () =>
                                                    setSelected([]),
                                                onError: (errors) => {
                                                    toast.error(
                                                        readError(
                                                            errors,
                                                            'ids',
                                                        ) ??
                                                            readError(
                                                                errors,
                                                                'intake',
                                                            ) ??
                                                            'These intakes could not be approved.',
                                                    );
                                                },
                                            },
                                        )
                                    }
                                />
                            )}
                            <PrintSoonButton />
                            {can('intakes.export') && (
                                <Button variant="outline" size="sm" asChild>
                                    <a
                                        href={exportHref(filters, selected)}
                                        title="Selected rows include personal data under the Data Privacy Act."
                                    >
                                        Export selected
                                    </a>
                                </Button>
                            )}
                        </>
                    }
                    leading={
                        <div
                            className="flex gap-1 overflow-x-auto border-b border-zinc-200 px-3 py-2"
                            role="tablist"
                            aria-label="Intake status"
                        >
                            {TABS.map((tab) => {
                                const active = filters.status === tab.key;

                                return (
                                    <button
                                        key={tab.count}
                                        type="button"
                                        role="tab"
                                        aria-selected={active}
                                        className={cn(
                                            'inline-flex h-8 shrink-0 items-center gap-1.5 rounded-full px-3 text-[13px]',
                                            active
                                                ? 'bg-zinc-900 font-medium text-white'
                                                : 'text-zinc-600 hover:bg-zinc-100',
                                        )}
                                        onClick={() =>
                                            visit({ status: tab.key })
                                        }
                                    >
                                        {tab.label}
                                        <span
                                            className={cn(
                                                'rounded-full px-1.5 text-[11px] tabular-nums',
                                                active
                                                    ? 'bg-white/15 text-white'
                                                    : 'bg-zinc-100 text-zinc-600',
                                            )}
                                        >
                                            {tabCounts[
                                                tab.count
                                            ].toLocaleString('en-US')}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    }
                    search={{
                        value: filters.search,
                        placeholder: 'Search name or control no.',
                        label: 'Search intakes by client name or control number',
                    }}
                    filterControls={(apply) => (
                        <IntakeFilters
                            filters={filters}
                            options={options}
                            filtering={filtering}
                            visit={apply}
                        />
                    )}
                    error={
                        loadError
                            ? {
                                  title: "Couldn't load intakes",
                                  description:
                                      'The list could not be loaded. Nothing was changed.',
                                  onRetry: () => {
                                      clearLoadError();
                                      router.reload();
                                  },
                              }
                            : null
                    }
                    empty={{
                        title: filtering
                            ? 'No intakes match these filters'
                            : 'No intakes yet',
                        description: filtering
                            ? 'Try a wider date range or clear the filters.'
                            : 'New intakes show up here after they are saved.',
                        actions: filtering ? (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() =>
                                    visit(clearedTableQuery(filters))
                                }
                            >
                                Clear filters
                            </Button>
                        ) : can('intakes.create') ? (
                            <Button asChild>
                                <Link href={create.url()}>New intake</Link>
                            </Button>
                        ) : undefined,
                    }}
                    columns={[
                        {
                            id: 'control_number',
                            header: 'Control no.',
                            sortable: true,
                            cell: (row) => (
                                <Link
                                    href={show.url(row.id)}
                                    className="font-medium text-zinc-900 hover:text-brand"
                                >
                                    {row.control_number ?? '—'}
                                </Link>
                            ),
                        },
                        {
                            id: 'client',
                            header: 'Client',
                            sortable: true,
                            cell: (row) => (
                                <div className="flex items-center gap-2.5">
                                    <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-[11px] font-medium text-zinc-600">
                                        {initials(row.client_name)}
                                    </span>
                                    <span className="min-w-0">
                                        <span className="block truncate font-medium text-zinc-900">
                                            {row.client_name}
                                        </span>
                                        {row.client_place && (
                                            <span className="block truncate text-[12px] text-zinc-500">
                                                {row.client_place}
                                            </span>
                                        )}
                                    </span>
                                </div>
                            ),
                        },
                        {
                            id: 'beneficiary',
                            header: 'Beneficiary',
                            cell: (row) => row.beneficiary_name,
                        },
                        {
                            id: 'assistance',
                            header: 'Assistance',
                            cell: (row) => row.assistance ?? '—',
                        },
                        {
                            id: 'amount',
                            header: 'Amount · type',
                            sortable: true,
                            cell: (row) => (
                                <span>
                                    <span className="block font-medium text-zinc-900 tabular-nums">
                                        {row.amount
                                            ? formatPeso(row.amount)
                                            : '—'}
                                    </span>
                                    <span className="block text-[12px] text-zinc-500">
                                        {row.type ?? '—'}
                                    </span>
                                </span>
                            ),
                        },
                        {
                            id: 'status',
                            header: 'Status',
                            sortable: true,
                            cell: (row) => (
                                <StatusBadge status={asStatus(row.status)} />
                            ),
                        },
                        {
                            id: 'created_at',
                            header: 'Encoded',
                            sortable: true,
                            cell: (row) => (
                                <span className="text-zinc-500">
                                    {row.encoded_at}
                                </span>
                            ),
                        },
                        {
                            id: 'actions',
                            header: 'Actions',
                            className: 'text-right',
                            cell: (row) => (
                                <IntakeActions
                                    intake={row}
                                    onReturn={() =>
                                        setReturning({
                                            id: row.id,
                                            client_name: row.client_name,
                                            control_number: row.control_number,
                                            amount: row.amount,
                                            type: row.type,
                                        })
                                    }
                                />
                            ),
                        },
                    ]}
                />
            </div>
            <ReturnIntakeDialog
                intake={returning}
                open={returning !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setReturning(null);
                    }
                }}
            />
        </>
    );
}

function BulkApprove({
    disabled,
    onClick,
}: {
    disabled: boolean;
    onClick: () => void;
}) {
    const button = (
        <Button
            type="button"
            variant="outline"
            size="sm"
            className="text-emerald-700"
            disabled={disabled}
            onClick={onClick}
        >
            Approve
        </Button>
    );

    if (!disabled) {
        return button;
    }

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <span tabIndex={0} className="inline-flex">
                    {button}
                </span>
            </TooltipTrigger>
            <TooltipContent>
                Only intakes for review can be approved
            </TooltipContent>
        </Tooltip>
    );
}

function IntakeFilters({
    filters,
    options,
    filtering,
    visit,
}: {
    filters: Filters;
    options: PageProps['options'];
    filtering: boolean;
    visit: (patch: TableQuery) => void;
}) {
    return (
        <>
            <span className="inline-flex h-9 items-center gap-1.5 rounded-full border border-zinc-200 bg-white px-3 text-[13px] text-zinc-600">
                <span className="text-zinc-500">Date</span>
                <input
                    type="date"
                    className="h-8 bg-transparent text-[13px] text-zinc-900 outline-none"
                    value={filters.date_from}
                    aria-label="Encoded from"
                    onChange={(event) =>
                        visit({ date_from: event.target.value })
                    }
                />
                <span aria-hidden className="text-zinc-300">
                    –
                </span>
                <input
                    type="date"
                    className="h-8 bg-transparent text-[13px] text-zinc-900 outline-none"
                    value={filters.date_to}
                    aria-label="Encoded to"
                    onChange={(event) => visit({ date_to: event.target.value })}
                />
                {(filters.date_from !== '' || filters.date_to !== '') && (
                    <ClearChip
                        label="date"
                        onClick={() => visit({ date_from: '', date_to: '' })}
                    />
                )}
            </span>
            <ChipSelect
                label="Type"
                value={filters.type}
                onChange={(type) => visit({ type })}
                onClear={() => visit({ type: '' })}
            >
                <option value="">Any</option>
                {options.types.map((type) => (
                    <option key={type.value} value={type.value}>
                        {type.label}
                    </option>
                ))}
            </ChipSelect>
            <ChipSelect
                label="Municipality"
                value={filters.municipality_id}
                onChange={(municipality_id) => visit({ municipality_id })}
                onClear={() => visit({ municipality_id: '' })}
            >
                <option value="">Any</option>
                {options.municipalities.map((municipality) => (
                    <option key={municipality.id} value={municipality.id}>
                        {municipality.name}
                    </option>
                ))}
            </ChipSelect>
            <ChipSelect
                label="Fund source"
                value={filters.fund_source_id}
                onChange={(fund_source_id) => visit({ fund_source_id })}
                onClear={() => visit({ fund_source_id: '' })}
            >
                <option value="">Any</option>
                {options.fund_sources.map((fund) => (
                    <option key={fund.id} value={fund.id}>
                        {fund.title}
                    </option>
                ))}
            </ChipSelect>
            {filtering && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => visit(clearedTableQuery(filters))}
                >
                    Clear all
                </Button>
            )}
        </>
    );
}

function ChipSelect({
    label,
    value,
    onChange,
    onClear,
    children,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
    onClear: () => void;
    children: ReactNode;
}) {
    return (
        <span className="inline-flex h-9 items-center gap-1 rounded-full border border-zinc-200 bg-white pr-1 pl-3 text-[13px] text-zinc-600">
            <span className="text-zinc-500">{label}</span>
            <select
                className="h-8 max-w-40 bg-transparent pr-1 text-[13px] text-zinc-900 outline-none"
                value={value}
                aria-label={`Filter by ${label}`}
                onChange={(event) => onChange(event.target.value)}
            >
                {children}
            </select>
            {value !== '' && <ClearChip label={label} onClick={onClear} />}
        </span>
    );
}

function ClearChip({ label, onClick }: { label: string; onClick: () => void }) {
    return (
        <button
            type="button"
            className="rounded-full p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700"
            aria-label={`Remove ${label} filter`}
            onClick={onClick}
        >
            <X className="size-3" aria-hidden />
        </button>
    );
}
