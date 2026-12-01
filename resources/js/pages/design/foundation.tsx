import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import {
    DataTable,
    useServerLoading,
    type DataTableSort,
} from '@/components/data-table';
import { FormField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { StatusBadge, type StatusName } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/lib/can';

type Row = {
    id: number;
    control_no: string;
    client: string;
    initials: string;
    assistance: string;
    type: string;
    amount: number;
    status: StatusName;
    encoded_at: string;
};

type PageProps = {
    rows: Row[];
    meta: {
        from: number | null;
        to: number | null;
        total: number;
        currentPage: number;
        lastPage: number;
        perPage: number;
    };
    sort: DataTableSort;
    filters: {
        status: string;
        search: string;
        date: string;
        perPage: number;
    };
    tabCounts: Record<string, number>;
    error: {
        title: string;
        description: string;
        reference: string;
    } | null;
};

const tabs = [
    'All',
    'Draft',
    'For review',
    'Approved',
    'Released',
    'Returned',
] as const;

const emptyMeta = {
    from: null,
    to: null,
    total: 0,
    currentPage: 1,
    lastPage: 1,
    perPage: 12,
};

function peso(amount: number): string {
    return `₱${amount.toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
}

function isTypingTarget(target: EventTarget | null): boolean {
    if (!(target instanceof HTMLElement)) {
        return false;
    }

    const tag = target.tagName;

    return (
        tag === 'INPUT' ||
        tag === 'TEXTAREA' ||
        tag === 'SELECT' ||
        target.isContentEditable
    );
}

export default function Foundation({
    rows,
    meta,
    sort,
    filters,
    tabCounts,
    error,
}: PageProps) {
    const can = useCan();
    const loading = useServerLoading();
    const searchRef = useRef<HTMLInputElement>(null);
    const { flash } = usePage().props;
    const [search, setSearch] = useState(filters.search);
    const [mobile, setMobile] = useState('');
    const [mobileError, setMobileError] = useState<string | undefined>();
    const [notice, setNotice] = useState<string | null>(null);
    const queryKey = JSON.stringify({
        status: filters.status,
        search: filters.search,
        date: filters.date,
        perPage: filters.perPage,
        sort,
        page: meta.currentPage,
    });
    const [seenQuery, setSeenQuery] = useState(queryKey);
    const [selected, setSelected] = useState<number[]>([]);

    function visit(patch: Record<string, string | number | null>) {
        const next: Record<string, string | number> = {
            status: filters.status,
            search: filters.search,
            date: filters.date,
            per_page: filters.perPage,
            sort: sort.column,
            direction: sort.direction,
            page: meta.currentPage,
        };

        for (const [key, value] of Object.entries(patch)) {
            const queryKeyName = key === 'perPage' ? 'per_page' : key;

            if (value === null || value === '') {
                delete next[queryKeyName];
            } else {
                next[queryKeyName] = value;
            }
        }

        router.get('/design/foundation', next, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    if (seenQuery !== queryKey) {
        setSeenQuery(queryKey);
        setSelected([]);
    }

    useEffect(() => {
        const timer = window.setTimeout(() => {
            if (search !== filters.search) {
                visit({ search, page: 1 });
            }
        }, 300);

        return () => window.clearTimeout(timer);
    }, [search, filters.search]);

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (
                event.key !== '/' ||
                event.metaKey ||
                event.ctrlKey ||
                event.altKey
            ) {
                return;
            }

            if (isTypingTarget(event.target)) {
                return;
            }

            event.preventDefault();
            searchRef.current?.focus();
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const later = (label: string) => {
        setNotice(
            `${label} ships with a later module. Nothing was exported or printed.`,
        );
    };

    return (
        <>
            <Head title="General Intakes" />
            <PageHeader
                title="General Intakes"
                subtitle="Every assistance request encoded by the office, newest first."
                crumbs={[
                    { title: 'Workspace', href: '/dashboard' },
                    { title: 'General Intakes', href: '/design/foundation' },
                ]}
                actions={
                    <>
                        {can('intakes.export') && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => later('Export')}
                            >
                                Export
                            </Button>
                        )}
                        {can('intakes.create') && (
                            <Button
                                type="button"
                                onClick={() => later('New intake')}
                            >
                                New intake
                            </Button>
                        )}
                    </>
                }
            />
            <div className="space-y-6 px-4 py-6 lg:px-8">
                <p className="text-[13px] text-zinc-500">
                    Sample rows for the shared table. The intakes module is a
                    later pull request.
                </p>
                {(flash.success || notice) && (
                    <p role="status" className="text-[13px] text-zinc-700">
                        {notice ?? flash.success}
                    </p>
                )}
                <DataTable
                    caption="Sample intakes"
                    columns={[
                        {
                            id: 'control_no',
                            header: 'Control no.',
                            sortable: true,
                            cell: (row) => (
                                <span className="font-medium text-zinc-950">
                                    {row.control_no}
                                </span>
                            ),
                        },
                        {
                            id: 'client',
                            header: 'Client',
                            sortable: true,
                            cell: (row) => (
                                <span className="inline-flex items-center gap-2">
                                    <span className="flex size-7 items-center justify-center rounded-full bg-zinc-100 text-[10px] font-medium text-zinc-700">
                                        {row.initials}
                                    </span>
                                    {row.client}
                                </span>
                            ),
                        },
                        {
                            id: 'assistance',
                            header: 'Assistance',
                            cell: (row) => row.assistance,
                        },
                        {
                            id: 'amount',
                            header: 'Amount',
                            sortable: true,
                            className: 'text-right',
                            cell: (row) => (
                                <span className="block text-right tabular-nums">
                                    {peso(row.amount)}
                                    <span className="mt-0.5 block text-[11px] text-zinc-500">
                                        {row.type}
                                    </span>
                                </span>
                            ),
                        },
                        {
                            id: 'status',
                            header: 'Status',
                            sortable: true,
                            cell: (row) => <StatusBadge status={row.status} />,
                        },
                        {
                            id: 'actions',
                            header: 'Actions',
                            cell: (row) => (
                                <RowActions
                                    status={row.status}
                                    onLater={later}
                                />
                            ),
                        },
                    ]}
                    rows={rows}
                    meta={meta}
                    sort={sort}
                    onSortChange={(next) =>
                        visit({
                            sort: next.column,
                            direction: next.direction,
                            page: 1,
                        })
                    }
                    onPageChange={(page) => visit({ page })}
                    onPerPageChange={(perPage) =>
                        visit({ per_page: perPage, page: 1 })
                    }
                    selected={selected}
                    onSelectedChange={setSelected}
                    onDelete={(ids) =>
                        router.post(
                            '/design/foundation/delete',
                            { ids },
                            {
                                preserveScroll: true,
                            },
                        )
                    }
                    loading={loading}
                    error={
                        error
                            ? {
                                  ...error,
                                  onRetry: () => visit({ state: null }),
                              }
                            : null
                    }
                    empty={{
                        title: 'No intakes match these filters',
                        description:
                            'Nothing matches this search. Try a wider date range or clear the filters.',
                        actions: (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    setSearch('');
                                    visit({
                                        search: null,
                                        date: null,
                                        status: 'all',
                                        state: null,
                                        page: 1,
                                    });
                                }}
                            >
                                Clear filters
                            </Button>
                        ),
                    }}
                    getRowLabel={(row) => row.client}
                    toolbar={
                        <div className="space-y-3 p-3">
                            <div
                                role="tablist"
                                aria-label="Status"
                                className="flex gap-1 overflow-x-auto"
                            >
                                {tabs.map((tab) => {
                                    const value = tab === 'All' ? 'all' : tab;
                                    const selectedTab =
                                        filters.status === value;

                                    return (
                                        <button
                                            key={tab}
                                            type="button"
                                            role="tab"
                                            aria-selected={selectedTab}
                                            className={
                                                selectedTab
                                                    ? 'rounded-md bg-zinc-100 px-2.5 py-1 text-[13px] font-medium text-zinc-950'
                                                    : 'rounded-md px-2.5 py-1 text-[13px] text-zinc-500 hover:bg-zinc-50'
                                            }
                                            onClick={() =>
                                                visit({
                                                    status: value,
                                                    page: 1,
                                                    state: null,
                                                })
                                            }
                                        >
                                            {tab}
                                            <span className="ml-1 text-zinc-400 tabular-nums">
                                                {tabCounts[tab] ?? 0}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                <label className="relative min-w-[220px] flex-1">
                                    <span className="sr-only">
                                        Search intakes
                                    </span>
                                    <input
                                        ref={searchRef}
                                        className="field pr-10"
                                        value={search}
                                        placeholder="Search name or control no."
                                        onChange={(event) =>
                                            setSearch(event.target.value)
                                        }
                                    />
                                    <kbd className="pointer-events-none absolute top-1/2 right-2 -translate-y-1/2 rounded border border-zinc-200 px-1 text-[10px] text-zinc-500">
                                        /
                                    </kbd>
                                </label>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() =>
                                        visit({
                                            date:
                                                filters.date === '2026-11'
                                                    ? null
                                                    : '2026-11',
                                            page: 1,
                                        })
                                    }
                                >
                                    Date
                                </Button>
                                {filters.date === '2026-11' && (
                                    <button
                                        type="button"
                                        className="inline-flex h-8 items-center gap-1 rounded-full border border-zinc-200 bg-white px-2 text-xs text-zinc-700"
                                        onClick={() =>
                                            visit({ date: null, page: 1 })
                                        }
                                    >
                                        Date · Nov 2026
                                        <span className="sr-only">
                                            Remove date filter
                                        </span>
                                        <span aria-hidden>×</span>
                                    </button>
                                )}
                                {(filters.search !== '' ||
                                    filters.date !== '') && (
                                    <button
                                        type="button"
                                        className="text-[13px] text-zinc-500 underline-offset-2 hover:underline"
                                        onClick={() => {
                                            setSearch('');
                                            visit({
                                                search: null,
                                                date: null,
                                                page: 1,
                                            });
                                        }}
                                    >
                                        Clear all
                                    </button>
                                )}
                            </div>
                        </div>
                    }
                    bulkActions={
                        <>
                            {can('reports.print') && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() => later('Generate PDFs')}
                                >
                                    Generate PDFs
                                </Button>
                            )}
                            {can('intakes.export') && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() => later('Export selected')}
                                >
                                    Export selected
                                </Button>
                            )}
                        </>
                    }
                />

                <section aria-labelledby="table-states">
                    <h2
                        id="table-states"
                        className="mb-3 text-sm font-semibold text-zinc-950"
                    >
                        Table states
                    </h2>
                    <div className="grid gap-4 lg:grid-cols-3">
                        <DataTable
                            variant="state"
                            loading
                            columns={[]}
                            rows={[]}
                            meta={emptyMeta}
                            caption="Loading"
                        />
                        <DataTable
                            variant="state"
                            columns={[]}
                            rows={[]}
                            meta={emptyMeta}
                            caption="Empty"
                            empty={{
                                title: 'No intakes match these filters',
                                description:
                                    'Nothing for this search. Try a wider date range or clear the filters.',
                            }}
                        />
                        <DataTable
                            variant="state"
                            columns={[]}
                            rows={[]}
                            meta={emptyMeta}
                            caption="Error"
                            error={{
                                title: "Couldn't load intakes",
                                description:
                                    'The server took too long to respond. Your filters are kept, so nothing is lost.',
                                reference: 'AMS-504-7F2K',
                                onRetry: () => later('Try again'),
                            }}
                        />
                    </div>
                </section>

                <section
                    aria-labelledby="field-sample"
                    className="card max-w-md p-5"
                >
                    <h2
                        id="field-sample"
                        className="mb-4 text-sm font-semibold text-zinc-950"
                    >
                        Field error
                    </h2>
                    <form
                        className="space-y-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            const digits = mobile.replace(/\D/g, '');
                            setMobileError(
                                digits.length === 10
                                    ? undefined
                                    : 'Enter all 10 digits after +63, e.g. 917 123 4567.',
                            );
                        }}
                    >
                        <FormField
                            name="mobile"
                            label="Mobile number"
                            required
                            error={mobileError}
                            hint="Province is fixed to Davao del Sur on the intake form."
                        >
                            <Input
                                inputMode="numeric"
                                value={mobile}
                                onChange={(event) =>
                                    setMobile(event.target.value)
                                }
                                placeholder="+63"
                            />
                        </FormField>
                        <Button type="submit">Check number</Button>
                    </form>
                </section>
            </div>
        </>
    );
}

function RowActions({
    status,
    onLater,
}: {
    status: StatusName;
    onLater: (label: string) => void;
}) {
    const can = useCan();
    const actions: Array<{ label: string; permission: string }> =
        status === 'Draft'
            ? [
                  { label: 'Edit', permission: 'intakes.edit' },
                  { label: 'Submit', permission: 'intakes.submit' },
              ]
            : status === 'For review'
              ? [
                    { label: 'Approve', permission: 'intakes.approve' },
                    { label: 'Return', permission: 'intakes.return' },
                ]
              : status === 'Approved'
                ? [{ label: 'Release', permission: 'intakes.release' }]
                : status === 'Returned'
                  ? [{ label: 'Edit', permission: 'intakes.edit' }]
                  : status === 'Released'
                    ? [{ label: 'View', permission: 'intakes.view' }]
                    : [];

    return (
        <div className="flex flex-wrap gap-1">
            {actions
                .filter((action) => can(action.permission))
                .map((action) => (
                    <Button
                        key={action.label}
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => onLater(action.label)}
                    >
                        {action.label}
                    </Button>
                ))}
        </div>
    );
}
