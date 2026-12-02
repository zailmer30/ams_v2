import { Head, usePage } from '@inertiajs/react';
import { Plus, type LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    DataTable,
    useServerLoading,
    type DataTableColumn,
} from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { FlashStatus } from '@/components/flash-status';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { paginatorMeta, type LaravelPaginator } from '@/lib/paginator';
import {
    clearedTableQuery,
    tableSortFromFilters,
    type TableQuery,
} from '@/lib/table-query';
import { visitTable } from '@/lib/table-visit';
import type { BreadcrumbItem } from '@/types';

export type LookupFilters = {
    search: string;
    status: string;
    per_page: number;
    sort: string;
    direction: string;
    year?: number;
};

export function LookupScreen<T extends { id: string }>({
    title,
    subtitle,
    crumbs,
    icon,
    resource,
    rows,
    filters,
    canView,
    canManage,
    newLabel,
    onCreate,
    columns,
    searchPlaceholder,
    searchLabel,
    emptyDescription,
    noun,
    preserveOnClear = [],
    before,
    getRowLabel,
}: {
    title: string;
    subtitle: string;
    crumbs: BreadcrumbItem[];
    icon: LucideIcon;
    resource: string;
    rows: LaravelPaginator<T>;
    filters: LookupFilters;
    canView: boolean;
    canManage: boolean;
    newLabel: string;
    onCreate: () => void;
    columns: DataTableColumn<T>[];
    searchPlaceholder: string;
    searchLabel: string;
    emptyDescription: string;
    noun?: string;
    preserveOnClear?: string[];
    before?: ReactNode;
    getRowLabel: (row: T) => string;
}) {
    const page = usePage();
    const loading = useServerLoading();
    const filtering = hasLookupFilters(filters, preserveOnClear);
    const listNoun = noun ?? title.toLowerCase();

    if (!canView) {
        return (
            <>
                <Head title={title} />
                <PageHeader title={title} />
                <div className="px-4 py-6 lg:px-8">
                    <div className="card">
                        <EmptyState
                            icon={icon}
                            title="No access"
                            description={`You don't have permission to view ${title.toLowerCase()}.`}
                        />
                    </div>
                </div>
            </>
        );
    }

    function clearFilters(): void {
        const patch = clearedTableQuery(filters);

        for (const key of preserveOnClear) {
            const value = filters[key as keyof LookupFilters];
            patch[key] = value === undefined ? '' : value;
        }

        visitTable(page.url, filters, patch, resource);
    }

    return (
        <>
            <Head title={title} />
            <PageHeader
                title={title}
                subtitle={subtitle}
                crumbs={crumbs}
                actions={
                    canManage ? (
                        <Button type="button" onClick={onCreate}>
                            <Plus />
                            {newLabel}
                        </Button>
                    ) : undefined
                }
            />
            <div className="space-y-4 px-4 py-6 lg:px-8">
                <FlashStatus className="space-y-2" />
                {before}
                <DataTable
                    caption={title}
                    resource={resource}
                    query={filters}
                    rows={rows.data}
                    meta={paginatorMeta(rows)}
                    sort={tableSortFromFilters(filters)}
                    loading={loading}
                    getRowLabel={getRowLabel}
                    search={{
                        value: filters.search,
                        placeholder: searchPlaceholder,
                        label: searchLabel,
                    }}
                    filterControls={(visit) => (
                        <>
                            <label className="flex min-w-0 items-center gap-2 text-[13px] text-zinc-600">
                                <span className="shrink-0">Status</span>
                                <select
                                    className="field h-9 w-full px-2 text-[13px] sm:w-40"
                                    value={filters.status}
                                    aria-label="Filter by status"
                                    onChange={(event) =>
                                        visit({ status: event.target.value })
                                    }
                                >
                                    <option value="">All</option>
                                    <option value="active">Active</option>
                                    <option value="deactivated">
                                        Deactivated
                                    </option>
                                </select>
                            </label>
                            {filtering && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={() =>
                                        visit(
                                            clearPatch(
                                                filters,
                                                preserveOnClear,
                                            ),
                                        )
                                    }
                                >
                                    Clear filters
                                </Button>
                            )}
                        </>
                    )}
                    empty={{
                        title: filtering
                            ? `No ${listNoun} match these filters`
                            : `No ${listNoun} yet`,
                        description: filtering
                            ? 'Try a different search or status.'
                            : emptyDescription,
                        actions: filtering ? (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={clearFilters}
                            >
                                Clear filters
                            </Button>
                        ) : canManage ? (
                            <Button type="button" onClick={onCreate}>
                                {newLabel}
                            </Button>
                        ) : undefined,
                    }}
                    columns={columns}
                />
            </div>
        </>
    );
}

function hasLookupFilters(
    filters: LookupFilters,
    preserveOnClear: string[],
): boolean {
    return Object.entries(filters).some(([key, value]) => {
        if (
            key === 'page' ||
            key === 'per_page' ||
            preserveOnClear.includes(key)
        ) {
            return false;
        }

        if (typeof value === 'string') {
            return value.trim() !== '';
        }

        return false;
    });
}

function clearPatch(
    filters: LookupFilters,
    preserveOnClear: string[],
): TableQuery {
    const patch = clearedTableQuery(filters);

    for (const key of preserveOnClear) {
        const value = filters[key as keyof LookupFilters];
        patch[key] = value === undefined ? '' : value;
    }

    return patch;
}
