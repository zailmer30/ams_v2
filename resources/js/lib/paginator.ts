import type { DataTableMeta } from '@/components/data-table';

export type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

export function paginatorMeta<T>(page: LaravelPaginator<T>): DataTableMeta {
    return {
        from: page.from,
        to: page.to,
        total: page.total,
        currentPage: Number(page.current_page) || 1,
        lastPage: Number(page.last_page) || 1,
        perPage: Number(page.per_page) || 15,
    };
}
