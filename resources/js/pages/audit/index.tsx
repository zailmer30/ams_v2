import { Head, usePage } from '@inertiajs/react';
import { ScrollText } from 'lucide-react';
import { useMemo } from 'react';
import { DataTable, useServerLoading } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { useCan } from '@/lib/can';
import { paginatorMeta, type LaravelPaginator } from '@/lib/paginator';
import {
    clearedTableQuery,
    hasActiveTableFilters,
    tableSortFromFilters,
} from '@/lib/table-query';
import { visitTable } from '@/lib/table-visit';
import { formatManilaDateTime } from '@/lib/time';
import { index as auditIndex } from '@/routes/audit';
import { index as rolesIndex } from '@/routes/roles';

type Actor = {
    id: number;
    name: string;
    email: string;
};

type AuditEntry = {
    id: number;
    action: string;
    actor: Actor | null;
    subject_type: string;
    subject_id: number;
    before: Record<string, unknown> | null;
    after: Record<string, unknown> | null;
    created_at: string | null;
};

const actionLabels: Record<string, string> = {
    'role.created': 'Role created',
    'role.renamed': 'Role renamed',
    'role.updated': 'Role description updated',
    'role.permissions_updated': 'Role permissions updated',
    'role.deleted': 'Role deleted',
    'user.roles_updated': 'User roles updated',
    'user.deactivated': 'User deactivated',
    'user.reactivated': 'User reactivated',
};

function actionLabel(action: string): string {
    return actionLabels[action] ?? action;
}

function JsonBlock({
    label,
    value,
}: {
    label: string;
    value: Record<string, unknown> | null;
}) {
    return (
        <div className="min-w-0">
            <h3 className="text-[13px] font-medium text-zinc-800">{label}</h3>
            <pre className="mt-1 max-h-64 overflow-auto rounded-lg bg-zinc-50 p-3 font-mono text-[11px] break-words whitespace-pre-wrap text-zinc-700">
                {value === null ? 'None' : JSON.stringify(value, null, 2)}
            </pre>
        </div>
    );
}

type AuditPageProps = {
    logs: LaravelPaginator<AuditEntry>;
    filters: {
        search: string;
        action: string;
        actor: string;
        subject_type: string;
        from: string;
        to: string;
        per_page: number;
        sort: string;
        direction: string;
    };
    actions: string[];
    actors: { id: number; name: string }[];
};

export default function AuditIndex({
    logs,
    filters,
    actions,
    actors,
}: AuditPageProps) {
    const can = useCan();
    const canView = can('audit.view');
    const canOpenRoles = can('roles.view');
    const page = usePage();
    const loading = useServerLoading();
    const filtering = hasActiveTableFilters(filters);

    const actionOptions = useMemo(() => {
        const names = new Set<string>(actions);

        if (filters.action !== '') {
            names.add(filters.action);
        }

        return [...names].sort((left, right) =>
            actionLabel(left).localeCompare(actionLabel(right)),
        );
    }, [actions, filters.action]);

    const actorOptions = useMemo(() => {
        const options = [...actors];

        if (
            filters.actor !== '' &&
            !options.some((actor) => String(actor.id) === filters.actor)
        ) {
            options.unshift({
                id: Number(filters.actor) || 0,
                name: `User #${filters.actor}`,
            });
        }

        return options;
    }, [actors, filters.actor]);

    const subjectTypes = useMemo(() => {
        const names = new Set<string>(['Role', 'User']);

        if (filters.subject_type !== '') {
            names.add(filters.subject_type);
        }

        for (const entry of logs.data) {
            if (entry.subject_type !== '') {
                names.add(entry.subject_type);
            }
        }

        return [...names].sort((left, right) => left.localeCompare(right));
    }, [filters.subject_type, logs.data]);

    if (!canView) {
        return (
            <>
                <Head title="Audit log" />
                <PageHeader title="Audit log" />
                <div className="px-4 py-6 lg:px-8">
                    <div className="card">
                        <EmptyState
                            icon={ScrollText}
                            title="No access"
                            description="You don't have permission to view the audit log."
                        />
                    </div>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title="Audit log" />
            <PageHeader
                title="Audit log"
                subtitle="Who changed roles, permissions, role assignments, and account access. Times are Philippine time (Asia/Manila)."
                crumbs={[
                    {
                        title: 'Administration',
                        href: canOpenRoles ? rolesIndex() : auditIndex(),
                    },
                    { title: 'Audit log', href: auditIndex() },
                ]}
            />
            <div className="px-4 py-6 lg:px-8">
                <DataTable
                    caption="Audit log"
                    resource="logs"
                    query={filters}
                    rows={logs.data}
                    meta={paginatorMeta(logs)}
                    sort={tableSortFromFilters(filters)}
                    loading={loading}
                    getRowLabel={(entry) => actionLabel(entry.action)}
                    search={{
                        value: filters.search,
                        placeholder: 'Search by actor, action, or subject',
                        label: 'Search audit entries',
                    }}
                    filterControls={(visit) => (
                        <>
                            <label className="flex min-w-0 items-center gap-2 text-[13px] text-zinc-600">
                                <span className="shrink-0">Action</span>
                                <select
                                    className="field h-9 w-full px-2 text-[13px] sm:w-56"
                                    value={filters.action}
                                    aria-label="Filter by action"
                                    onChange={(event) =>
                                        visit({ action: event.target.value })
                                    }
                                >
                                    <option value="">All actions</option>
                                    {actionOptions.map((name) => (
                                        <option key={name} value={name}>
                                            {actionLabel(name)}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label className="flex min-w-0 items-center gap-2 text-[13px] text-zinc-600">
                                <span className="shrink-0">Actor</span>
                                <select
                                    className="field h-9 w-full px-2 text-[13px] sm:w-44"
                                    value={filters.actor}
                                    aria-label="Filter by actor"
                                    onChange={(event) =>
                                        visit({ actor: event.target.value })
                                    }
                                >
                                    <option value="">All actors</option>
                                    {actorOptions.map((actor) => (
                                        <option
                                            key={actor.id}
                                            value={String(actor.id)}
                                        >
                                            {actor.name}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label className="flex min-w-0 items-center gap-2 text-[13px] text-zinc-600">
                                <span className="shrink-0">Subject</span>
                                <select
                                    className="field h-9 w-full px-2 text-[13px] sm:w-36"
                                    value={filters.subject_type}
                                    aria-label="Filter by subject type"
                                    onChange={(event) =>
                                        visit({
                                            subject_type: event.target.value,
                                        })
                                    }
                                >
                                    <option value="">All types</option>
                                    {subjectTypes.map((type) => (
                                        <option key={type} value={type}>
                                            {type}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label className="flex min-w-0 items-center gap-2 text-[13px] text-zinc-600">
                                <span className="shrink-0">From</span>
                                <input
                                    type="date"
                                    className="field h-9 w-full px-2 text-[13px] sm:w-40"
                                    value={filters.from}
                                    aria-label="From date"
                                    onChange={(event) =>
                                        visit({ from: event.target.value })
                                    }
                                />
                            </label>
                            <label className="flex min-w-0 items-center gap-2 text-[13px] text-zinc-600">
                                <span className="shrink-0">To</span>
                                <input
                                    type="date"
                                    className="field h-9 w-full px-2 text-[13px] sm:w-40"
                                    value={filters.to}
                                    aria-label="To date"
                                    onChange={(event) =>
                                        visit({ to: event.target.value })
                                    }
                                />
                            </label>
                            {filtering && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={() =>
                                        visit(clearedTableQuery(filters))
                                    }
                                >
                                    Clear filters
                                </Button>
                            )}
                        </>
                    )}
                    empty={{
                        title: filtering
                            ? 'No entries match these filters'
                            : 'No audit entries yet',
                        description: filtering
                            ? 'Try a different search, action, actor, or date range.'
                            : 'Changes to roles, permissions, and account access will show up here.',
                        actions: filtering ? (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() =>
                                    visitTable(
                                        page.url,
                                        filters,
                                        clearedTableQuery(filters),
                                        'logs',
                                    )
                                }
                            >
                                Clear filters
                            </Button>
                        ) : undefined,
                    }}
                    columns={[
                        {
                            id: 'actor',
                            header: 'Actor',
                            cell: (entry) => (
                                <div>
                                    <div className="font-medium text-zinc-950">
                                        {entry.actor?.name ?? 'System'}
                                    </div>
                                    {entry.actor?.email && (
                                        <div className="text-[12px] text-zinc-500">
                                            {entry.actor.email}
                                        </div>
                                    )}
                                </div>
                            ),
                        },
                        {
                            id: 'action',
                            header: 'Action',
                            cell: (entry) => (
                                <div>
                                    <div className="font-medium text-zinc-950">
                                        {actionLabel(entry.action)}
                                    </div>
                                    <div className="font-mono text-[11px] text-zinc-500">
                                        {entry.action}
                                    </div>
                                </div>
                            ),
                        },
                        {
                            id: 'subject',
                            header: 'Subject',
                            cell: (entry) => (
                                <span className="text-zinc-800">
                                    {entry.subject_type}{' '}
                                    <span className="font-mono text-[12px] text-zinc-500">
                                        #{entry.subject_id}
                                    </span>
                                </span>
                            ),
                        },
                        {
                            id: 'created_at',
                            header: 'Time',
                            sortable: true,
                            cell: (entry) => (
                                <time
                                    dateTime={entry.created_at ?? undefined}
                                    className="whitespace-nowrap text-zinc-700"
                                    title="Asia/Manila"
                                >
                                    {formatManilaDateTime(entry.created_at)}
                                </time>
                            ),
                        },
                        {
                            id: 'changes',
                            header: 'Changes',
                            cell: (entry) => (
                                <Dialog>
                                    <DialogTrigger asChild>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                        >
                                            Changes
                                        </Button>
                                    </DialogTrigger>
                                    <DialogContent className="sm:max-w-2xl">
                                        <DialogHeader>
                                            <DialogTitle>
                                                {actionLabel(entry.action)}
                                            </DialogTitle>
                                            <DialogDescription>
                                                {entry.actor?.name ?? 'System'}{' '}
                                                · {entry.subject_type} #
                                                {entry.subject_id} ·{' '}
                                                {formatManilaDateTime(
                                                    entry.created_at,
                                                )}
                                            </DialogDescription>
                                        </DialogHeader>
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <JsonBlock
                                                label="Before"
                                                value={entry.before}
                                            />
                                            <JsonBlock
                                                label="After"
                                                value={entry.after}
                                            />
                                        </div>
                                    </DialogContent>
                                </Dialog>
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

AuditIndex.layout = {
    breadcrumbs: [
        {
            title: 'Audit log',
            href: auditIndex(),
        },
    ],
};
