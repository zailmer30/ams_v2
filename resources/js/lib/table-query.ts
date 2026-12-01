export const TABLE_PAGE_SIZES = [10, 15, 25, 50, 100] as const;

export type TableQueryValue = string | number | boolean | null | undefined;

export type TableQuery = Record<string, TableQueryValue>;

const KEEP_ON_CLEAR = new Set(['per_page']);

function isEmptyQueryValue(value: TableQueryValue): boolean {
    if (typeof value === 'string') {
        return value.trim() === '';
    }

    return value === null || value === undefined;
}

function isDefaultPage(value: TableQueryValue): boolean {
    return value === 1 || value === '1';
}

export function compactQuery(query: TableQuery): Record<string, string> {
    const next: Record<string, string> = {};

    for (const [key, value] of Object.entries(query)) {
        if (isEmptyQueryValue(value)) {
            continue;
        }

        if (key === 'page' && isDefaultPage(value)) {
            continue;
        }

        next[key] = typeof value === 'string' ? value.trim() : String(value);
    }

    if (next.sort === undefined) {
        delete next.direction;
    }

    return next;
}

export function mergeTableQuery(
    current: TableQuery,
    patch: TableQuery,
): Record<string, string> {
    const merged: TableQuery = { ...current, ...patch };

    if (!Object.prototype.hasOwnProperty.call(patch, 'page')) {
        merged.page = 1;
    }

    return compactQuery(merged);
}

export function tablePath(url: string): string {
    const [path] = url.split('?');

    return path === undefined || path === '' ? '/' : path;
}

export function hasActiveTableFilters(query: TableQuery): boolean {
    return Object.entries(query).some(([key, value]) => {
        if (key === 'page' || key === 'per_page') {
            return false;
        }

        return !isEmptyQueryValue(value);
    });
}

export function tableSortFromFilters(filters: {
    sort: string;
    direction: string;
}): { column: string; direction: 'asc' | 'desc' } | null {
    if (filters.sort.trim() === '') {
        return null;
    }

    return {
        column: filters.sort,
        direction: filters.direction === 'desc' ? 'desc' : 'asc',
    };
}

export function clearedTableQuery(query: TableQuery): TableQuery {
    const patch: TableQuery = { page: 1 };

    for (const [key, value] of Object.entries(query)) {
        patch[key] = KEEP_ON_CLEAR.has(key) ? value : '';
    }

    return patch;
}
