import { Head, Link, router, usePage } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import { DataTable, useServerLoading } from '@/components/data-table';
import {
    IntakeFilters,
    useListLoadError,
    type AssistanceFilterOption,
    type IntakeFilterOptions,
    type IntakeFilterValues,
} from '@/components/intake-filters';
import { PageHeader } from '@/components/page-header';
import {
    ReportMenu,
    type ReportDocumentOption,
} from '@/components/report-menu';
import { StatusBadge, type StatusName } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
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
import { show } from '@/routes/intakes';

const RELOAD = ['intakes', 'filters', 'tabCounts', 'byType'] as const;

const STATUSES: readonly StatusName[] = [
    'For review',
    'Approved',
    'Released',
    'Returned',
];

const TABS = [
    { key: '', label: 'All', count: 'all' },
    { key: 'for_review', label: 'For review', count: 'for_review' },
    { key: 'approved', label: 'Approved', count: 'approved' },
    { key: 'released', label: 'Released', count: 'released' },
    { key: 'returned', label: 'Returned', count: 'returned' },
] as const;

type ReportRow = {
    id: string;
    control_number: string | null;
    client_name: string;
    client_place: string | null;
    beneficiary_name: string;
    assistance: string | null;
    amount: string | null;
    type: string | null;
    status: string;
    encoded_at: string;
    documents: ReportDocumentOption[];
};

type TabCounts = {
    all: number;
    for_review: number;
    approved: number;
    released: number;
    returned: number;
};

type TypeTotal = {
    key: string;
    name: string;
    count: number;
    amount: string;
};

type PageProps = {
    intakes: LaravelPaginator<ReportRow>;
    tabCounts: TabCounts;
    byType: TypeTotal[];
    documents: ReportDocumentOption[];
    filters: IntakeFilterValues;
    options: IntakeFilterOptions & {
        assistances: AssistanceFilterOption[];
    };
};

function asStatus(value: string): StatusName {
    return STATUSES.find((status) => status === value) ?? 'For review';
}

export default function ReportsIndex({
    intakes,
    tabCounts,
    byType,
    documents,
    filters,
    options,
}: PageProps) {
    const can = useCan();
    const page = usePage();
    const loading = useServerLoading();
    const [loadError, clearLoadError] = useListLoadError();
    const filtering = hasActiveTableFilters(filters);
    const typeTotal = byType.reduce(
        (sum, row) => sum + Number.parseFloat(row.amount),
        0,
    );

    function visit(patch: TableQuery): void {
        visitTable(page.url, filters, patch, 'intakes', RELOAD);
    }

    return (
        <>
            <Head title="Reports" />
            <PageHeader
                title="Reports"
                subtitle="Submitted intakes and the documents printed for them."
            />
            <div className="space-y-4 px-4 py-6 lg:px-8">
                <section className="grid gap-4 lg:grid-cols-3">
                    <div className="card p-4 sm:p-5 lg:col-span-2">
                        <div className="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 className="text-sm font-semibold text-zinc-900">
                                By intake type
                            </h2>
                            <span className="text-[12px] text-zinc-500">
                                Approved and released
                            </span>
                        </div>
                        <table className="mt-3 w-full text-[13px]">
                            <caption className="sr-only">
                                Approved and released intakes by type
                            </caption>
                            <thead>
                                <tr className="text-left text-[12px] text-zinc-500">
                                    <th className="py-2 font-medium">Type</th>
                                    <th className="py-2 text-right font-medium">
                                        Intakes
                                    </th>
                                    <th className="py-2 text-right font-medium">
                                        Amount
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-zinc-100">
                                {byType.map((row) => (
                                    <tr key={row.key}>
                                        <td className="py-2.5">
                                            <button
                                                type="button"
                                                className={cn(
                                                    'text-left text-zinc-700 hover:text-brand',
                                                    filters.type === row.key &&
                                                        'font-medium text-zinc-900',
                                                )}
                                                onClick={() =>
                                                    visit({
                                                        type:
                                                            filters.type ===
                                                            row.key
                                                                ? ''
                                                                : row.key,
                                                    })
                                                }
                                            >
                                                {row.name}
                                            </button>
                                        </td>
                                        <td className="py-2.5 text-right text-zinc-600 tabular-nums">
                                            {row.count.toLocaleString('en-PH')}
                                        </td>
                                        <td className="py-2.5 text-right font-medium text-zinc-900 tabular-nums">
                                            {formatPeso(row.amount)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                            <tfoot>
                                <tr className="border-t border-zinc-200">
                                    <td className="py-2.5 font-medium text-zinc-900">
                                        Total
                                    </td>
                                    <td className="py-2.5 text-right text-zinc-600 tabular-nums">
                                        {byType
                                            .reduce(
                                                (sum, row) => sum + row.count,
                                                0,
                                            )
                                            .toLocaleString('en-PH')}
                                    </td>
                                    <td className="py-2.5 text-right font-semibold text-zinc-900 tabular-nums">
                                        {formatPeso(typeTotal.toFixed(2))}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div className="card p-4 sm:p-5">
                        <h2 className="text-sm font-semibold text-zinc-900">
                            Documents
                        </h2>
                        <p className="mt-1 text-[12px] text-zinc-500">
                            Printed per intake on 8.5 × 13 in paper. Money
                            documents print once the intake is approved.
                        </p>
                        <ul className="mt-3 divide-y divide-zinc-100 text-[13px]">
                            {documents.map((document) => (
                                <li
                                    key={document.key}
                                    className="flex items-center justify-between gap-2 py-2"
                                >
                                    <span className="flex items-center gap-2 text-zinc-700">
                                        <FileText
                                            className="size-4 text-zinc-400"
                                            aria-hidden
                                        />
                                        {document.label}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                </section>
                <DataTable
                    caption="Submitted intakes"
                    resource="intakes"
                    query={filters}
                    only={RELOAD}
                    rows={intakes.data}
                    meta={paginatorMeta(intakes)}
                    sort={tableSortFromFilters(filters)}
                    loading={loading}
                    getRowLabel={(row) => row.client_name}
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
                        label: 'Search reports by client name or control number',
                    }}
                    filterControls={(apply) => (
                        <IntakeFilters
                            filters={filters}
                            options={options}
                            assistances={options.assistances}
                            filtering={filtering}
                            visit={apply}
                        />
                    )}
                    error={
                        loadError
                            ? {
                                  title: "Couldn't load reports",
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
                            : 'No submitted intakes yet',
                        description: filtering
                            ? 'Try a wider date range or clear the filters.'
                            : 'Intakes show up here once they are submitted for review.',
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
                        ) : undefined,
                    }}
                    columns={[
                        {
                            id: 'control_number',
                            header: 'Control no.',
                            sortable: true,
                            cell: (row) =>
                                can('intakes.view') ? (
                                    <Link
                                        href={show.url(row.id)}
                                        className="font-medium text-zinc-900 hover:text-brand"
                                    >
                                        {row.control_number ?? '—'}
                                    </Link>
                                ) : (
                                    <span className="font-medium text-zinc-900">
                                        {row.control_number ?? '—'}
                                    </span>
                                ),
                        },
                        {
                            id: 'client',
                            header: 'Client',
                            sortable: true,
                            cell: (row) => (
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
                            ),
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
                            cell: (row) =>
                                row.documents.length > 0 ? (
                                    <ReportMenu
                                        intakeId={row.id}
                                        documents={row.documents}
                                        label={
                                            can('reports.print')
                                                ? 'Generate PDF'
                                                : 'Preview'
                                        }
                                    />
                                ) : (
                                    <span className="text-[12px] text-zinc-400">
                                        Nothing to print yet
                                    </span>
                                ),
                        },
                    ]}
                />
            </div>
        </>
    );
}
