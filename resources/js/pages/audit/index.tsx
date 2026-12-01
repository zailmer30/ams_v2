import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { index as auditIndex } from '@/routes/audit';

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

export default function AuditIndex({
    logs,
}: {
    logs: {
        data: AuditEntry[];
        links: { url: string | null; label: string; active: boolean }[];
    };
}) {
    return (
        <>
            <Head title="Audit log" />
            <div className="flex flex-col gap-6 p-4 lg:p-8">
                <Heading
                    title="Audit log"
                    description="Who changed roles, permissions, role assignments, and account access."
                />
                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">When</th>
                                <th className="px-4 py-3">Who</th>
                                <th className="px-4 py-3">Action</th>
                                <th className="px-4 py-3">Subject</th>
                                <th className="px-4 py-3">Before</th>
                                <th className="px-4 py-3">After</th>
                            </tr>
                        </thead>
                        <tbody>
                            {logs.data.map((entry) => (
                                <tr
                                    key={entry.id}
                                    className="border-b align-top"
                                >
                                    <td className="px-4 py-3 whitespace-nowrap">
                                        {entry.created_at}
                                    </td>
                                    <td className="px-4 py-3">
                                        {entry.actor
                                            ? entry.actor.name
                                            : 'System'}
                                    </td>
                                    <td className="px-4 py-3">
                                        {actionLabels[entry.action] ??
                                            entry.action}
                                    </td>
                                    <td className="px-4 py-3">
                                        {entry.subject_type} #{entry.subject_id}
                                    </td>
                                    <td className="px-4 py-3">
                                        <pre className="max-w-xs text-xs whitespace-pre-wrap">
                                            {JSON.stringify(
                                                entry.before,
                                                null,
                                                2,
                                            )}
                                        </pre>
                                    </td>
                                    <td className="px-4 py-3">
                                        <pre className="max-w-xs text-xs whitespace-pre-wrap">
                                            {JSON.stringify(
                                                entry.after,
                                                null,
                                                2,
                                            )}
                                        </pre>
                                    </td>
                                </tr>
                            ))}
                            {logs.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        No audit entries yet.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <div className="flex flex-wrap gap-2">
                    {logs.links.map((link) =>
                        link.url ? (
                            <Link
                                key={link.label}
                                href={link.url}
                                className={`rounded-md border px-3 py-1 text-sm ${link.active ? 'bg-muted' : ''}`}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ) : (
                            <span
                                key={link.label}
                                className="px-3 py-1 text-sm text-muted-foreground"
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ),
                    )}
                </div>
            </div>
        </>
    );
}

AuditIndex.layout = {
    breadcrumbs: [
        { title: 'Administration', href: auditIndex() },
        { title: 'Audit log', href: auditIndex() },
    ],
};
