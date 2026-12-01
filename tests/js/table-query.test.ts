import assert from 'node:assert/strict';
import {
    clearedTableQuery,
    compactQuery,
    hasActiveTableFilters,
    mergeTableQuery,
    tablePath,
    tableSortFromFilters,
} from '../../resources/js/lib/table-query.ts';

assert.deepEqual(
    compactQuery({
        search: '  ',
        role: '',
        status: null,
        actor: undefined,
        per_page: 15,
        page: 1,
    }),
    { per_page: '15' },
);

assert.deepEqual(
    compactQuery({ search: '', page: '1', sort: '', direction: 'desc' }),
    {},
);

assert.deepEqual(compactQuery({ sort: 'name', direction: 'asc', page: 2 }), {
    sort: 'name',
    direction: 'asc',
    page: '2',
});

assert.deepEqual(
    mergeTableQuery(
        { search: 'ana', role: 'clerk', per_page: 15, page: 3 },
        { role: '', status: 'active' },
    ),
    { search: 'ana', status: 'active', per_page: '15' },
);

assert.deepEqual(
    mergeTableQuery({ search: 'ana', per_page: 25, page: 2 }, { page: 4 }),
    { search: 'ana', per_page: '25', page: '4' },
);

assert.equal(tablePath('/users?search=ana&page=2'), '/users');
assert.equal(tablePath('/audit'), '/audit');
assert.equal(tablePath(''), '/');

assert.equal(
    hasActiveTableFilters({
        search: '',
        role: '',
        per_page: 15,
        page: 2,
    }),
    false,
);
assert.equal(
    hasActiveTableFilters({ search: 'ana', per_page: 15, page: 1 }),
    true,
);

assert.deepEqual(
    compactQuery(
        clearedTableQuery({
            search: 'ana',
            role: 'clerk',
            status: 'active',
            sort: 'name',
            direction: 'asc',
            per_page: 25,
            page: 3,
        }),
    ),
    { per_page: '25' },
);

assert.equal(tableSortFromFilters({ sort: '', direction: 'desc' }), null);
assert.deepEqual(tableSortFromFilters({ sort: 'name', direction: 'desc' }), {
    column: 'name',
    direction: 'desc',
});
assert.deepEqual(tableSortFromFilters({ sort: 'email', direction: '' }), {
    column: 'email',
    direction: 'asc',
});
