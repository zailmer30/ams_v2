import { Head, router } from '@inertiajs/react';
import { ScrollText, Search } from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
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
import { useSlashFocus } from '@/hooks/use-slash-focus';
import { useCan } from '@/lib/can';
import { paginatorMeta, type LaravelPaginator } from '@/lib/paginator';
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
    };
    actions: string[];
    actors: { id: number; name: string }[];
};

export default function AuditIndex({ logs }: AuditPageProps) {
    const can = useCan();
    const canView = can('audit.view');
    const canOpenRoles = can('roles.view');
    const loading = useServerLoading();
    const searchRef = useRef<HTMLInputElement>(null);
    const [query, setQuery] = useState('');
    const [action, setAction] = useState('');

    useSlashFocus(searchRef);

    const actionOptions = useMemo(() => {
        const names = new Set<string>([
            ...Object.keys(actionLabels),
            ...logs.data.map((entry) => entry.action),
        ]);

        return [...names].sort((left, right) =>
            actionLabel(left).localeCompare(actionLabel(right)),
        );
    }, [logs.data]);

    const needle = query.trim().toLowerCase();
    const filtered = logs.data.filter((entry) => {
        if (action !== '' && entry.action !== action) {
            return false;
        }

        if (needle === '') {
            return true;
        }

        const haystack = [
            entry.actor?.name ?? 'System',
            entry.actor?.email ?? '',
            entry.action,
            actionLabel(entry.action),
            entry.subject_type,
            String(entry.subject_id),
        ]
            .join(' ')
            .toLowerCase();

        return haystack.includes(needle);
    });
    const filtering = needle !== '' || action !== '';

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
                    rows={filtered}
                    meta={paginatorMeta(logs)}
                    loading={loading}
                    getRowLabel={(entry) => actionLabel(entry.action)}
                    onPageChange={(page) => {
                        router.get(
                            auditIndex.url({
                                query: page <= 1 ? {} : { page },
                            }),
                            {},
                            { preserveState: true, preserveScroll: true },
                        );
                    }}
                    empty={{
                        title: filtering
                            ? 'No entries on this page'
                            : 'No audit entries yet',
                        description: filtering
                            ? 'Nothing on this page matches these filters. Try another page or clear them.'
                            : 'Changes to roles, permissions, and account access will show up here.',
                        actions: filtering ? (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    setQuery('');
                                    setAction('');
                                }}
                            >
                                Clear filters
                            </Button>
                        ) : undefined,
                    }}
                    toolbar={
                        <div className="space-y-2 border-b border-zinc-200 p-3">
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <label className="relative block min-w-0 flex-1">
                                    <span className="sr-only">
                                        Filter audit entries
                                    </span>
                                    <Search
                                        className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400"
                                        aria-hidden
                                    />
                                    <input
                                        ref={searchRef}
                                        className="field h-9 pr-3 pl-9 text-[13px]"
                                        value={query}
                                        placeholder="Filter by actor, action, or subject"
                                        onChange={(event) =>
                                            setQuery(event.target.value)
                                        }
                                    />
                                </label>
                                <label className="flex items-center gap-2 text-[13px] text-zinc-600">
                                    <span className="shrink-0">Action</span>
                                    <select
                                        className="field h-9 w-full px-2 text-[13px] sm:w-56"
                                        value={action}
                                        aria-label="Filter by action"
                                        onChange={(event) =>
                                            setAction(event.target.value)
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
                                {filtering && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => {
                                            setQuery('');
                                            setAction('');
                                        }}
                                    >
                                        Clear
                                    </Button>
                                )}
                            </div>
                            {filtering && (
                                <p className="text-[12px] text-zinc-500">
                                    {filtered.length} of {logs.data.length} on
                                    this page match. Filters apply to the loaded
                                    page.
                                </p>
                            )}
                        </div>
                    }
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
                            id: 'time',
                            header: 'Time',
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
