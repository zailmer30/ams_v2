import { router, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowUp, CircleAlert, Search } from 'lucide-react';
import { useEffect, useId, useRef, useState, type ReactNode } from 'react';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useSlashFocus } from '@/hooks/use-slash-focus';
import { useCan } from '@/lib/can';
import { TABLE_PAGE_SIZES, type TableQuery } from '@/lib/table-query';
import { visitTable } from '@/lib/table-visit';
import { cn } from '@/lib/utils';

export type DataTableColumn<T> = {
    id: string;
    header: string;
    sortable?: boolean;
    className?: string;
    cell: (row: T) => ReactNode;
};

export type DataTableMeta = {
    from: number | null;
    to: number | null;
    total: number;
    currentPage: number;
    lastPage: number;
    perPage: number;
};

export type DataTableSort = {
    column: string;
    direction: 'asc' | 'desc';
};

export type DataTableSearch = {
    value: string;
    placeholder?: string;
    label?: string;
};

export type DataTableVisit = (patch: TableQuery) => void;

export type DataTableProps<T extends { id: string | number }> = {
    columns: DataTableColumn<T>[];
    rows: T[];
    meta: DataTableMeta;
    sort?: DataTableSort | null;
    onSortChange?: (sort: DataTableSort) => void;
    onPageChange?: (page: number) => void;
    onPerPageChange?: (perPage: number) => void;
    resource?: string;
    query?: TableQuery;
    search?: DataTableSearch;
    filterControls?: ReactNode | ((visit: DataTableVisit) => ReactNode);
    selected?: Array<T['id']>;
    onSelectedChange?: (ids: Array<T['id']>) => void;
    canDelete?: (row: T) => boolean;
    onDelete?: (ids: Array<T['id']>) => void;
    deletePermission?: string | false;
    bulkActions?: ReactNode;
    loading?: boolean;
    error?: {
        title: string;
        description?: string;
        reference?: string;
        onRetry?: () => void;
    } | null;
    empty?: {
        title: string;
        description?: string;
        actions?: ReactNode;
    } | null;
    toolbar?: ReactNode;
    leading?: ReactNode;
    only?: readonly string[];
    caption?: string;
    variant?: 'table' | 'state';
    getRowLabel?: (row: T) => string;
};

function pageList(current: number, last: number): Array<number | 'gap'> {
    if (last <= 7) {
        return Array.from({ length: last }, (_, index) => index + 1);
    }

    if (current <= 3) {
        return [1, 2, 3, 'gap', last];
    }

    if (current >= last - 2) {
        return [1, 'gap', last - 2, last - 1, last];
    }

    return [1, 'gap', current - 1, current, current + 1, 'gap', last];
}

function rowStatus(row: object): string | undefined {
    if ('status' in row && typeof row.status === 'string') {
        return row.status;
    }

    return undefined;
}

export function useServerLoading(): boolean {
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const stopStart = router.on('start', () => setLoading(true));
        const stopFinish = router.on('finish', () => setLoading(false));

        return () => {
            stopStart();
            stopFinish();
        };
    }, []);

    return loading;
}

export function DataTable<T extends { id: string | number }>({
    columns,
    rows,
    meta,
    sort = null,
    onSortChange,
    onPageChange,
    onPerPageChange,
    resource,
    query = {},
    search: searchConfig,
    filterControls,
    selected = [],
    onSelectedChange,
    canDelete,
    onDelete,
    deletePermission = 'intakes.delete',
    bulkActions,
    loading = false,
    error = null,
    empty = null,
    toolbar,
    leading,
    only,
    caption = 'Records',
    variant = 'table',
    getRowLabel,
}: DataTableProps<T>) {
    const canAccess = useCan();
    const page = usePage();
    const captionId = useId();
    const searchRef = useRef<HTMLInputElement>(null);
    const queryRef = useRef(query);
    const [search, setSearch] = useState(searchConfig?.value ?? '');
    const mayDelete =
        Boolean(onDelete) &&
        (deletePermission === false || canAccess(deletePermission));
    const deletable =
        canDelete ??
        ((row: T) =>
            rowStatus(row) === 'Draft' &&
            (deletePermission === false || canAccess(deletePermission)));
    const selectedOnPage = rows.filter((row) => selected.includes(row.id));
    const pageSizes = [...new Set([...TABLE_PAGE_SIZES, meta.perPage])]
        .filter((size) => Number.isFinite(size) && size > 0)
        .sort((left, right) => left - right);
    const allSelected =
        rows.length > 0 && selectedOnPage.length === rows.length;
    const someSelected = selectedOnPage.length > 0 && !allSelected;
    const blockedDelete = selected.some((id) => {
        const row = rows.find((candidate) => candidate.id === id);

        return row ? !deletable(row) : true;
    });
    const showSearch = searchConfig !== undefined;
    const controls =
        typeof filterControls === 'function' ? null : filterControls;

    queryRef.current = query;

    useSlashFocus(searchRef);

    const visit: DataTableVisit = (patch) => {
        if (resource === undefined) {
            return;
        }

        visitTable(page.url, queryRef.current, patch, resource, only);
    };

    const renderedControls =
        typeof filterControls === 'function' ? filterControls(visit) : controls;

    useEffect(() => {
        if (document.activeElement === searchRef.current) {
            return;
        }

        setSearch(searchConfig?.value ?? '');
    }, [searchConfig?.value]);

    useEffect(() => {
        if (!showSearch || resource === undefined) {
            return;
        }

        const handle = window.setTimeout(() => {
            const next = search.trim();
            const current = String(queryRef.current.search ?? '').trim();

            if (next === current) {
                return;
            }

            visitTable(
                page.url,
                queryRef.current,
                { search: next },
                resource,
                only,
            );
        }, 300);

        return () => window.clearTimeout(handle);
    }, [only, page.url, resource, search, showSearch]);

    if (variant === 'state') {
        return (
            <div className="card flex min-h-[280px] items-center justify-center">
                {loading ? (
                    <StateSkeleton />
                ) : error ? (
                    <EmptyState
                        icon={CircleAlert}
                        tone="danger"
                        title={error.title}
                        description={error.description}
                        reference={error.reference}
                        actions={
                            error.onRetry ? (
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={error.onRetry}
                                >
                                    Try again
                                </Button>
                            ) : undefined
                        }
                    />
                ) : (
                    <EmptyState
                        title={empty?.title ?? 'Nothing to show'}
                        description={empty?.description}
                        actions={empty?.actions}
                    />
                )}
            </div>
        );
    }

    const toggleAll = (checked: boolean) => {
        if (!onSelectedChange) {
            return;
        }

        if (checked) {
            const ids = new Set(selected);
            rows.forEach((row) => ids.add(row.id));
            onSelectedChange([...ids]);

            return;
        }

        const pageIds = new Set(rows.map((row) => row.id));
        onSelectedChange(selected.filter((id) => !pageIds.has(id)));
    };

    const toggleOne = (id: T['id'], checked: boolean) => {
        if (!onSelectedChange) {
            return;
        }

        onSelectedChange(
            checked
                ? [...selected, id]
                : selected.filter((current) => current !== id),
        );
    };

    const changeSort = (column: string) => {
        const next: DataTableSort =
            sort?.column === column
                ? {
                      column,
                      direction: sort.direction === 'asc' ? 'desc' : 'asc',
                  }
                : { column, direction: 'asc' };

        onSortChange?.(next);
        visit({ sort: next.column, direction: next.direction });
    };

    const changePage = (nextPage: number) => {
        onPageChange?.(nextPage);
        visit({ page: nextPage });
    };

    const changePerPage = (perPage: number) => {
        onPerPageChange?.(perPage);
        visit({ per_page: perPage });
    };

    const canChangePage = onPageChange !== undefined || resource !== undefined;
    const canChangePerPage =
        onPerPageChange !== undefined || resource !== undefined;

    return (
        <div className="card overflow-hidden">
            {leading}
            {(showSearch || renderedControls) && (
                <div className="border-b border-zinc-200 p-3">
                    <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                        {searchConfig !== undefined && (
                            <form
                                className="relative min-w-0 flex-1"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    visit({ search: search.trim() });
                                }}
                            >
                                <label className="relative block">
                                    <span className="sr-only">
                                        {searchConfig.label ?? 'Search'}
                                    </span>
                                    <Search
                                        className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400"
                                        aria-hidden
                                    />
                                    <input
                                        ref={searchRef}
                                        className="field h-9 pr-3 pl-9 text-[13px]"
                                        value={search}
                                        placeholder={
                                            searchConfig.placeholder ?? 'Search'
                                        }
                                        onChange={(event) =>
                                            setSearch(event.target.value)
                                        }
                                    />
                                </label>
                            </form>
                        )}
                        {renderedControls}
                    </div>
                </div>
            )}
            {toolbar}
            {selected.length > 0 && (
                <div className="flex flex-wrap items-center gap-2 border-y border-zinc-200 bg-zinc-50 px-3 py-2">
                    <p className="text-[13px] font-medium text-zinc-800">
                        {selected.length} selected
                    </p>
                    <div className="ml-auto flex flex-wrap items-center gap-2">
                        {bulkActions}
                        {mayDelete && (
                            <DeleteDraftsButton
                                disabled={
                                    blockedDelete || selected.length === 0
                                }
                                onDelete={() => onDelete?.(selected)}
                            />
                        )}
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => onSelectedChange?.([])}
                        >
                            Clear selection
                        </Button>
                    </div>
                </div>
            )}

            {error ? (
                <EmptyState
                    icon={CircleAlert}
                    tone="danger"
                    title={error.title}
                    description={error.description}
                    reference={error.reference}
                    actions={
                        error.onRetry ? (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={error.onRetry}
                            >
                                Try again
                            </Button>
                        ) : undefined
                    }
                />
            ) : !loading && rows.length === 0 ? (
                <EmptyState
                    title={empty?.title ?? 'Nothing to show'}
                    description={empty?.description}
                    actions={empty?.actions}
                />
            ) : (
                <>
                    <div className="hidden overflow-x-auto md:block">
                        <table
                            className="w-full min-w-[960px] border-collapse text-left"
                            aria-labelledby={captionId}
                            aria-busy={loading}
                        >
                            <caption id={captionId} className="sr-only">
                                {caption}
                            </caption>
                            <thead>
                                <tr className="border-b border-zinc-200 text-[11px] font-medium tracking-wide text-zinc-500 uppercase">
                                    {onSelectedChange && (
                                        <th
                                            scope="col"
                                            className="w-10 px-3 py-2"
                                        >
                                            <Checkbox
                                                checked={
                                                    someSelected
                                                        ? 'indeterminate'
                                                        : allSelected
                                                }
                                                onCheckedChange={(value) =>
                                                    toggleAll(value === true)
                                                }
                                                aria-label="Select all rows on this page"
                                                className="data-[state=checked]:border-zinc-900 data-[state=checked]:bg-zinc-900 data-[state=indeterminate]:border-zinc-900 data-[state=indeterminate]:bg-zinc-900"
                                                disabled={loading}
                                            />
                                        </th>
                                    )}
                                    {columns.map((column) => {
                                        const active =
                                            sort?.column === column.id;
                                        const ariaSort = active
                                            ? sort?.direction === 'asc'
                                                ? 'ascending'
                                                : 'descending'
                                            : 'none';

                                        return (
                                            <th
                                                key={column.id}
                                                scope="col"
                                                aria-sort={
                                                    column.sortable
                                                        ? ariaSort
                                                        : undefined
                                                }
                                                className={cn(
                                                    'px-3 py-2 font-medium',
                                                    column.className,
                                                )}
                                            >
                                                {column.sortable ? (
                                                    <button
                                                        type="button"
                                                        className="inline-flex items-center gap-1 rounded-sm text-zinc-500 hover:text-zinc-900"
                                                        onClick={() =>
                                                            changeSort(
                                                                column.id,
                                                            )
                                                        }
                                                    >
                                                        {column.header}
                                                        {active &&
                                                            (sort?.direction ===
                                                            'asc' ? (
                                                                <ArrowUp
                                                                    className="size-3"
                                                                    aria-hidden
                                                                />
                                                            ) : (
                                                                <ArrowDown
                                                                    className="size-3"
                                                                    aria-hidden
                                                                />
                                                            ))}
                                                    </button>
                                                ) : (
                                                    column.header
                                                )}
                                            </th>
                                        );
                                    })}
                                </tr>
                            </thead>
                            <tbody>
                                {loading
                                    ? Array.from({ length: 6 }, (_, index) => (
                                          <tr
                                              key={`skeleton-${index}`}
                                              className="border-b border-zinc-100"
                                          >
                                              {onSelectedChange && (
                                                  <td className="px-3 py-3">
                                                      <div className="skeleton h-4 w-4" />
                                                  </td>
                                              )}
                                              {columns.map((column) => (
                                                  <td
                                                      key={column.id}
                                                      className="px-3 py-3"
                                                  >
                                                      <div className="skeleton h-3 w-full max-w-40" />
                                                  </td>
                                              ))}
                                          </tr>
                                      ))
                                    : rows.map((row) => {
                                          const label =
                                              getRowLabel?.(row) ??
                                              `row ${row.id}`;

                                          return (
                                              <tr
                                                  key={row.id}
                                                  className="border-b border-zinc-100 text-[13px] text-zinc-800"
                                              >
                                                  {onSelectedChange && (
                                                      <td className="px-3 py-2.5">
                                                          <Checkbox
                                                              checked={selected.includes(
                                                                  row.id,
                                                              )}
                                                              onCheckedChange={(
                                                                  value,
                                                              ) =>
                                                                  toggleOne(
                                                                      row.id,
                                                                      value ===
                                                                          true,
                                                                  )
                                                              }
                                                              aria-label={`Select ${label}`}
                                                              className="data-[state=checked]:border-zinc-900 data-[state=checked]:bg-zinc-900 data-[state=indeterminate]:border-zinc-900 data-[state=indeterminate]:bg-zinc-900"
                                                          />
                                                      </td>
                                                  )}
                                                  {columns.map((column) => (
                                                      <td
                                                          key={column.id}
                                                          className={cn(
                                                              'px-3 py-2.5',
                                                              column.className,
                                                          )}
                                                      >
                                                          {column.cell(row)}
                                                      </td>
                                                  ))}
                                              </tr>
                                          );
                                      })}
                            </tbody>
                        </table>
                    </div>
                    <div className="divide-y divide-zinc-100 md:hidden">
                        {loading
                            ? Array.from({ length: 4 }, (_, index) => (
                                  <div key={index} className="space-y-2 p-4">
                                      <div className="skeleton h-3 w-1/3" />
                                      <div className="skeleton h-3 w-2/3" />
                                  </div>
                              ))
                            : rows.map((row) => (
                                  <article
                                      key={row.id}
                                      className="space-y-1 p-4"
                                  >
                                      {columns.map((column) => (
                                          <div
                                              key={column.id}
                                              className="flex items-start justify-between gap-3 text-[13px]"
                                          >
                                              <span className="text-zinc-500">
                                                  {column.header}
                                              </span>
                                              <span className="text-right text-zinc-900">
                                                  {column.cell(row)}
                                              </span>
                                          </div>
                                      ))}
                                  </article>
                              ))}
                    </div>
                </>
            )}

            <div className="flex flex-col gap-3 border-t border-zinc-200 px-3 py-3 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-[13px] text-zinc-500">
                    {meta.total === 0 || meta.from === null || meta.to === null
                        ? 'Showing 0'
                        : `Showing ${meta.from.toLocaleString('en-US')}–${meta.to.toLocaleString('en-US')} of ${meta.total.toLocaleString('en-US')}`}
                </p>
                <div className="flex flex-wrap items-center gap-2">
                    <label className="flex items-center gap-2 text-[13px] text-zinc-500">
                        Rows
                        <select
                            className="field h-8 w-[4.5rem] px-2 text-[13px] disabled:cursor-not-allowed disabled:bg-zinc-50 disabled:text-zinc-500"
                            value={meta.perPage}
                            aria-label="Rows per page"
                            disabled={!canChangePerPage}
                            title={
                                canChangePerPage
                                    ? undefined
                                    : 'This list uses a fixed page size.'
                            }
                            onChange={(event) =>
                                changePerPage(Number(event.target.value))
                            }
                        >
                            {pageSizes.map((size) => (
                                <option key={size} value={size}>
                                    {size}
                                </option>
                            ))}
                        </select>
                    </label>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={!canChangePage || meta.currentPage <= 1}
                        onClick={() => changePage(meta.currentPage - 1)}
                    >
                        Prev
                    </Button>
                    {pageList(meta.currentPage, Math.max(meta.lastPage, 1)).map(
                        (item, index) =>
                            item === 'gap' ? (
                                <span
                                    key={`gap-${index}`}
                                    className="px-1 text-zinc-400"
                                    aria-hidden
                                >
                                    …
                                </span>
                            ) : (
                                <button
                                    key={item}
                                    type="button"
                                    aria-current={
                                        item === meta.currentPage
                                            ? 'page'
                                            : undefined
                                    }
                                    aria-label={`Page ${item}`}
                                    className={cn(
                                        'inline-flex h-8 min-w-8 items-center justify-center rounded-md px-2 text-[13px]',
                                        item === meta.currentPage
                                            ? 'bg-zinc-900 text-white'
                                            : 'text-zinc-600 hover:bg-zinc-100',
                                    )}
                                    onClick={() => changePage(item)}
                                >
                                    {item}
                                </button>
                            ),
                    )}
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={
                            !canChangePage || meta.currentPage >= meta.lastPage
                        }
                        onClick={() => changePage(meta.currentPage + 1)}
                    >
                        Next
                    </Button>
                </div>
            </div>
        </div>
    );
}

function DeleteDraftsButton({
    disabled,
    onDelete,
}: {
    disabled: boolean;
    onDelete: () => void;
}) {
    const button = (
        <Button
            type="button"
            variant="outline"
            size="sm"
            disabled={disabled}
            onClick={onDelete}
            className="text-red-700"
        >
            Delete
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
            <TooltipContent>Only drafts can be deleted</TooltipContent>
        </Tooltip>
    );
}

function StateSkeleton() {
    return (
        <div className="w-full max-w-sm space-y-3 px-8" aria-hidden>
            {Array.from({ length: 4 }, (_, index) => (
                <div key={index} className="skeleton h-3 w-full" />
            ))}
            <p className="sr-only">Loading</p>
        </div>
    );
}
