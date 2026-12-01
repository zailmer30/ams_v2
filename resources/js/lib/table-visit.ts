import { router } from '@inertiajs/react';
import { mergeTableQuery, tablePath, type TableQuery } from '@/lib/table-query';

export function visitTable(
    url: string,
    current: TableQuery,
    patch: TableQuery,
    resource: string,
    only?: readonly string[],
): void {
    router.get(tablePath(url), mergeTableQuery(current, patch), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: only === undefined ? [resource, 'filters'] : [...only],
    });
}
