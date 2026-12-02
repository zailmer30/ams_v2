import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Banknote,
    ClipboardCheck,
    Eye,
    FileText,
    Lock,
    Plus,
    ScrollText,
    Search,
    Shield,
    ShieldCheck,
    Ticket,
    Trash2,
    TriangleAlert,
    UserRound,
    Users,
    type LucideIcon,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import { FlashStatus } from '@/components/flash-status';
import { FormField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useSlashFocus } from '@/hooks/use-slash-focus';
import { useCan } from '@/lib/can';
import { errorsFor, readError, sharedErrors } from '@/lib/form-errors';
import { cn } from '@/lib/utils';
import { index as auditIndex } from '@/routes/audit';
import { destroy, index, store, update } from '@/routes/roles';
import { index as usersIndex } from '@/routes/users';

type RoleSummary = {
    id: string;
    key: string;
    name: string;
    description: string | null;
    user_count: number;
    system: boolean;
};

type ModuleRow = {
    key: string;
    label: string;
    actions: string[];
};

type RolesPageProps = {
    roles: RoleSummary[];
    selectedRoleId: string | null;
    modules: ModuleRow[];
    actions: string[];
    granted: string[];
};

type ChipHint = {
    text: string;
    tone: 'amber' | 'muted';
};

type PermissionChip = {
    permission: string;
    label: string;
    hint?: ChipHint;
};

type PermissionSection = {
    id: string;
    title: string;
    chips: PermissionChip[];
};

const chipLabels: Record<string, string> = {
    'queue.view': 'View queue',
    'queue.serve': 'Serve at a counter',
    'queue.issue': 'Issue tickets',
    'queue_services.manage': 'Services',
    'counters.manage': 'Counters',
    'devices.manage': 'Devices',
    'queue_media.manage': 'TV media',
    'settings.manage': 'Settings',
    'audit.view': 'Audit log',
};

const chipHints: Record<string, ChipHint> = {
    'intakes.delete': { text: 'Drafts only', tone: 'muted' },
    'intakes.return': { text: 'Needs a remark', tone: 'muted' },
    'intakes.export': {
        text: 'Allows bulk export of client personal data',
        tone: 'amber',
    },
    'fund_sources.manage': { text: 'Add, edit, delete', tone: 'muted' },
    'assistances.manage': { text: 'Add, edit, delete', tone: 'muted' },
    'payees.manage': { text: 'Add, edit, delete', tone: 'muted' },
    'municipalities.manage': { text: 'Add, edit, delete', tone: 'muted' },
    'devices.manage': { text: 'Kiosks and TVs', tone: 'muted' },
};

const sectionTitles: Record<string, string> = {
    dashboard: 'Dashboard',
    users: 'Users',
    roles: 'Roles',
    intakes: 'Intakes',
    fund_sources: 'Fund sources',
    assistances: 'Assistances',
    payees: 'Payees',
    municipalities: 'Municipalities and barangays',
    reports: 'Reports',
    queue: 'Queue',
};

const combinedGroups: { id: string; title: string; keys: string[] }[] = [
    {
        id: 'queue-setup',
        title: 'Queue setup',
        keys: ['queue_services', 'counters', 'devices', 'queue_media'],
    },
    {
        id: 'system',
        title: 'System',
        keys: ['settings', 'audit'],
    },
];

const roleIcons: Record<string, LucideIcon> = {
    administrator: ShieldCheck,
    'social-worker': UserRound,
    encoder: FileText,
    reviewer: ClipboardCheck,
    approver: ClipboardCheck,
    finance: Banknote,
    'releasing-officer': Banknote,
    'queue-staff': Ticket,
    viewer: Eye,
};

function titleCase(value: string): string {
    return value.charAt(0).toUpperCase() + value.slice(1);
}

function permissionName(moduleKey: string, action: string): string {
    return `${moduleKey}.${action}`;
}

function labelFor(moduleKey: string, action: string): string {
    return chipLabels[permissionName(moduleKey, action)] ?? titleCase(action);
}

function orderedActions(module: ModuleRow, actionOrder: string[]): string[] {
    const rank = new Map(actionOrder.map((action, index) => [action, index]));

    return [...module.actions].sort(
        (left, right) => (rank.get(left) ?? 999) - (rank.get(right) ?? 999),
    );
}

function chipFor(module: ModuleRow, action: string): PermissionChip {
    const permission = permissionName(module.key, action);

    return {
        permission,
        label: labelFor(module.key, action),
        hint: chipHints[permission],
    };
}

function buildSections(
    modules: ModuleRow[],
    actionOrder: string[],
): PermissionSection[] {
    const byKey = new Map(modules.map((module) => [module.key, module]));
    const consumed = new Set<string>();
    const sections: PermissionSection[] = [];

    const pushGroup = (
        id: string,
        title: string,
        members: ModuleRow[],
    ): void => {
        sections.push({
            id,
            title,
            chips: members.flatMap((module) =>
                orderedActions(module, actionOrder).map((action) =>
                    chipFor(module, action),
                ),
            ),
        });
    };

    for (const module of modules) {
        if (consumed.has(module.key)) {
            continue;
        }

        const group = combinedGroups.find((item) =>
            item.keys.includes(module.key),
        );

        if (group) {
            const members = group.keys
                .map((key) => byKey.get(key))
                .filter((item): item is ModuleRow => item !== undefined);

            for (const member of members) {
                consumed.add(member.key);
            }

            if (members.length > 0) {
                pushGroup(group.id, group.title, members);
            }

            continue;
        }

        consumed.add(module.key);
        pushGroup(module.key, sectionTitles[module.key] ?? module.label, [
            module,
        ]);
    }

    return sections;
}

function roleIcon(role: RoleSummary): LucideIcon {
    if (role.system) {
        return Shield;
    }

    return roleIcons[role.key] ?? Users;
}

function AlertText({ message }: { message: string }) {
    return (
        <p
            role="alert"
            className="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[13px] font-medium text-red-700"
        >
            <TriangleAlert className="mt-0.5 size-4 shrink-0" aria-hidden />
            {message}
        </p>
    );
}

function IntakeFlow() {
    return (
        <div className="flex flex-col gap-1.5 text-[12px] text-zinc-500">
            <p className="flex flex-wrap items-center gap-x-1.5 gap-y-1">
                <span>Intakes:</span>
                <StatusBadge status="Draft" />
                <span>→ submit →</span>
                <StatusBadge status="For review" />
                <span>→ approve →</span>
                <StatusBadge status="Approved" />
                <span>→ release →</span>
                <StatusBadge status="Released" />
            </p>
            <p className="flex flex-wrap items-center gap-x-1.5 gap-y-1">
                <span>Or:</span>
                <StatusBadge status="For review" />
                <span>→ return →</span>
                <StatusBadge status="Returned" />
                <span>· a remark is required</span>
            </p>
        </div>
    );
}

export default function RolesIndex({
    roles,
    selectedRoleId,
    modules,
    actions,
    granted,
}: RolesPageProps) {
    const can = useCan();
    const canView = can('roles.view');
    const canCreate = can('roles.create');
    const canAudit = can('audit.view');
    const searchRef = useRef<HTMLInputElement>(null);
    const [roleQuery, setRoleQuery] = useState('');
    const [creating, setCreating] = useState(false);
    const createForm = useForm({
        name: '',
        description: '',
        permissions: [] as string[],
    });

    useSlashFocus(searchRef);

    const selected = roles.find((role) => role.id === selectedRoleId) ?? null;
    const query = roleQuery.trim().toLowerCase();
    const visibleRoles = roles.filter((role) => {
        if (query === '') {
            return true;
        }

        return (
            role.name.toLowerCase().includes(query) ||
            role.key.toLowerCase().includes(query) ||
            (role.description ?? '').toLowerCase().includes(query)
        );
    });

    if (!canView) {
        return (
            <>
                <Head title="Roles & Permissions" />
                <PageHeader title="Roles & Permissions" />
                <div className="px-4 py-6 lg:px-8">
                    <div className="card">
                        <EmptyState
                            icon={Lock}
                            title="No access"
                            description="You don't have permission to view roles."
                        />
                    </div>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title="Roles & Permissions" />
            <PageHeader
                title="Roles & Permissions"
                subtitle="Decide what each role can see and do. Users get the permissions of every role they hold."
                crumbs={[
                    { title: 'Administration', href: index() },
                    { title: 'Roles & Permissions', href: index() },
                ]}
                actions={
                    canAudit ? (
                        <Button variant="outline" asChild>
                            <Link href={auditIndex()}>
                                <ScrollText />
                                Audit log
                            </Link>
                        </Button>
                    ) : undefined
                }
            />
            <div className="px-4 py-6 lg:px-8">
                <FlashStatus />
                <div className="grid min-w-0 grid-cols-[minmax(0,1fr)] items-start gap-4 lg:grid-cols-[340px_minmax(0,1fr)]">
                    <aside className="card flex min-w-0 flex-col overflow-hidden lg:sticky lg:top-4 lg:max-h-[calc(100vh-2rem)]">
                        <div className="space-y-3 border-b border-zinc-100 p-3">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="text-[13px] font-semibold text-zinc-950">
                                    Roles{' '}
                                    <span className="font-medium text-zinc-500 tabular-nums">
                                        {roles.length}
                                    </span>
                                </h2>
                                {canCreate && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setCreating(true)}
                                    >
                                        <Plus />
                                        New role
                                    </Button>
                                )}
                            </div>
                            <label className="relative block">
                                <span className="sr-only">Search roles</span>
                                <Search
                                    className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400"
                                    aria-hidden
                                />
                                <input
                                    ref={searchRef}
                                    className="field h-9 pr-3 pl-9 text-[13px]"
                                    value={roleQuery}
                                    placeholder="Search roles"
                                    onChange={(event) =>
                                        setRoleQuery(event.target.value)
                                    }
                                />
                            </label>
                        </div>
                        <ul className="space-y-0.5 p-2 lg:min-h-0 lg:flex-1 lg:overflow-y-auto">
                            {visibleRoles.map((role) => {
                                const Icon = roleIcon(role);
                                const current = role.id === selected?.id;

                                return (
                                    <li key={role.id}>
                                        <Link
                                            href={index.url({
                                                query: { role: role.id },
                                            })}
                                            preserveScroll
                                            aria-current={
                                                current ? 'true' : undefined
                                            }
                                            className={cn(
                                                'flex min-w-0 items-center gap-2.5 rounded-lg px-2.5 py-2',
                                                current
                                                    ? 'bg-zinc-100'
                                                    : 'hover:bg-zinc-50',
                                            )}
                                        >
                                            <Icon
                                                className={cn(
                                                    'size-4 shrink-0',
                                                    current
                                                        ? 'text-brand'
                                                        : 'text-zinc-400',
                                                )}
                                                aria-hidden
                                            />
                                            <span className="min-w-0 flex-1">
                                                <span className="flex min-w-0 items-center gap-1.5">
                                                    <span className="min-w-0 truncate text-[13px] font-medium text-zinc-950">
                                                        {role.name}
                                                    </span>
                                                    {role.system && (
                                                        <span className="shrink-0 rounded border border-zinc-200 bg-white px-1 text-[10px] leading-4 font-medium text-zinc-500">
                                                            System role
                                                        </span>
                                                    )}
                                                </span>
                                                <span className="mt-0.5 block truncate text-[12px] text-zinc-500">
                                                    {role.description ||
                                                        role.key}
                                                </span>
                                            </span>
                                            <span className="shrink-0 text-[12px] text-zinc-500 tabular-nums">
                                                {role.user_count}
                                            </span>
                                        </Link>
                                    </li>
                                );
                            })}
                            {visibleRoles.length === 0 && (
                                <li className="px-2 py-6 text-center text-[13px] text-zinc-500">
                                    No roles match this search.
                                </li>
                            )}
                        </ul>
                    </aside>

                    {selected ? (
                        <RoleEditor
                            key={selected.id}
                            role={selected}
                            modules={modules}
                            actionOrder={actions}
                            granted={granted}
                        />
                    ) : (
                        <div className="card">
                            <EmptyState
                                icon={Shield}
                                title="No roles yet"
                                description="Create a role to decide what staff can see and do."
                                actions={
                                    canCreate ? (
                                        <Button
                                            type="button"
                                            onClick={() => setCreating(true)}
                                        >
                                            New role
                                        </Button>
                                    ) : undefined
                                }
                            />
                        </div>
                    )}
                </div>
            </div>

            <Dialog
                open={creating}
                onOpenChange={(open) => {
                    setCreating(open);

                    if (!open) {
                        createForm.reset();
                        createForm.clearErrors();
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>New role</DialogTitle>
                        <DialogDescription>
                            The role starts with no permissions. You can grant
                            them after it is created.
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        className="space-y-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            createForm.post(store.url(), {
                                preserveScroll: true,
                                onSuccess: () => setCreating(false),
                            });
                        }}
                    >
                        <FormField
                            name="new-role-name"
                            label="Role name"
                            required
                            error={createForm.errors.name}
                        >
                            <input
                                className="field"
                                value={createForm.data.name}
                                autoComplete="off"
                                maxLength={255}
                                onChange={(event) =>
                                    createForm.setData(
                                        'name',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                        <FormField
                            name="new-role-description"
                            label="Description"
                            error={createForm.errors.description}
                        >
                            <textarea
                                className="field h-auto min-h-24 py-2"
                                value={createForm.data.description}
                                maxLength={2000}
                                rows={3}
                                onChange={(event) =>
                                    createForm.setData(
                                        'description',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setCreating(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={createForm.processing}
                            >
                                Create role
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

function RoleEditor({
    role,
    modules,
    actionOrder,
    granted,
}: {
    role: RoleSummary;
    modules: ModuleRow[];
    actionOrder: string[];
    granted: string[];
}) {
    const can = useCan();
    const canEdit = can('roles.edit') && !role.system;
    const canDelete = can('roles.delete') && !role.system;
    const canManageUsers = can('users.view');
    const pageErrors = sharedErrors(usePage().props.errors);
    const known = new Set(
        modules.flatMap((module) =>
            module.actions.map((action) => permissionName(module.key, action)),
        ),
    );
    const baseline = granted.filter((name) => known.has(name));
    const form = useForm({
        name: role.name,
        description: role.description ?? '',
        permissions: baseline,
    });
    const [filter, setFilter] = useState('');
    const [confirmDelete, setConfirmDelete] = useState(false);
    const sections = buildSections(modules, actionOrder);
    const total = sections.reduce(
        (count, section) => count + section.chips.length,
        0,
    );
    const grantedCount = sections.reduce(
        (count, section) =>
            count +
            section.chips.filter((chip) =>
                form.data.permissions.includes(chip.permission),
            ).length,
        0,
    );
    const permissionChanges = (() => {
        const before = new Set(baseline);
        const after = new Set(form.data.permissions);
        let count = 0;

        for (const name of before) {
            if (!after.has(name)) {
                count += 1;
            }
        }

        for (const name of after) {
            if (!before.has(name)) {
                count += 1;
            }
        }

        return count;
    })();
    const changeCount =
        permissionChanges +
        (form.data.name !== role.name ? 1 : 0) +
        (form.data.description !== (role.description ?? '') ? 1 : 0);
    const dirty = changeCount > 0;
    const needle = filter.trim().toLowerCase();
    const roleError = readError(form.errors, 'role') ?? pageErrors.role;
    const permissionErrors = [
        ...new Set([
            ...errorsFor(form.errors, 'permissions'),
            ...errorsFor(pageErrors, 'permissions'),
        ]),
    ];

    function toggle(permission: string, enabled: boolean): void {
        if (!canEdit) {
            return;
        }

        form.setData((current) => {
            const next = new Set(current.permissions);

            if (enabled) {
                next.add(permission);
            } else {
                next.delete(permission);
            }

            return { ...current, permissions: [...next] };
        });
    }

    function toggleMany(names: string[], enabled: boolean): void {
        if (!canEdit) {
            return;
        }

        form.setData((current) => {
            const next = new Set(current.permissions);

            for (const name of names) {
                if (enabled) {
                    next.add(name);
                } else {
                    next.delete(name);
                }
            }

            return { ...current, permissions: [...next] };
        });
    }

    function discard(): void {
        form.setData({
            name: role.name,
            description: role.description ?? '',
            permissions: baseline,
        });
        form.clearErrors();
    }

    const visibleSections = sections
        .map((section) => {
            const chips =
                needle === ''
                    ? section.chips
                    : section.chips.filter((chip) => {
                          const hint = chip.hint?.text.toLowerCase() ?? '';

                          return (
                              section.title.toLowerCase().includes(needle) ||
                              chip.label.toLowerCase().includes(needle) ||
                              chip.permission.toLowerCase().includes(needle) ||
                              hint.includes(needle)
                          );
                      });

            return { ...section, chips };
        })
        .filter((section) => section.chips.length > 0);

    return (
        <section
            className={cn(
                'card min-w-0 p-4 sm:p-5',
                dirty && canEdit && 'mb-40 sm:mb-28',
            )}
            aria-labelledby="role-details-heading"
        >
            <div className="flex flex-col gap-3 border-b border-zinc-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
                <h2
                    id="role-details-heading"
                    className="text-sm font-semibold text-zinc-950"
                >
                    Role details
                </h2>
                <div className="flex items-center gap-3">
                    <div className="flex items-center gap-2 text-[13px] text-zinc-600">
                        <span className="flex size-7 items-center justify-center rounded-full bg-zinc-900 text-white">
                            <Users className="size-3.5" aria-hidden />
                        </span>
                        <span>
                            <span className="font-medium text-zinc-950 tabular-nums">
                                {role.user_count}
                            </span>{' '}
                            {role.user_count === 1 ? 'user' : 'users'}
                        </span>
                        {canManageUsers && (
                            <>
                                <span aria-hidden className="text-zinc-300">
                                    ·
                                </span>
                                <Link
                                    href={usersIndex()}
                                    className="font-medium text-zinc-800 underline-offset-2 hover:underline"
                                >
                                    Manage
                                </Link>
                            </>
                        )}
                    </div>
                    {canDelete && (
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            aria-label={`Delete ${role.name}`}
                            onClick={() => setConfirmDelete(true)}
                        >
                            <Trash2 />
                        </Button>
                    )}
                </div>
            </div>

            <div className="mt-4 space-y-4">
                {role.system && (
                    <p className="flex items-start gap-2 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2.5 text-[13px] text-zinc-700">
                        <Lock
                            className="mt-0.5 size-4 shrink-0 text-zinc-500"
                            aria-hidden
                        />
                        Super Admin is a system role. It always has every
                        permission, so these boxes can't be changed, and the
                        role can't be renamed or deleted.
                    </p>
                )}
                {roleError && <AlertText message={roleError} />}

                <form
                    id="role-editor"
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();

                        if (!canEdit) {
                            return;
                        }

                        form.put(update.url(role.id), {
                            preserveScroll: true,
                            onError: (errors) => {
                                const message =
                                    readError(errors, 'role') ??
                                    errorsFor(errors, 'permissions')[0];

                                if (message) {
                                    toast.error(message);
                                }
                            },
                        });
                    }}
                >
                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="space-y-1.5">
                            <FormField
                                name="role-name"
                                label="Role name"
                                required
                                error={form.errors.name ?? pageErrors.name}
                            >
                                <input
                                    className="field"
                                    value={form.data.name}
                                    disabled={!canEdit}
                                    autoComplete="off"
                                    maxLength={255}
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                />
                            </FormField>
                            <p className="font-mono text-[11px] text-zinc-500">
                                Key: {role.key}
                            </p>
                        </div>
                        <FormField
                            name="role-description"
                            label="Description"
                            error={
                                form.errors.description ??
                                pageErrors.description
                            }
                        >
                            <textarea
                                className="field h-auto min-h-24 py-2"
                                value={form.data.description}
                                disabled={!canEdit}
                                maxLength={2000}
                                rows={3}
                                onChange={(event) =>
                                    form.setData(
                                        'description',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                    </div>

                    <div className="space-y-4 border-t border-zinc-100 pt-4">
                        <div className="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                            <div>
                                <h3 className="text-sm font-semibold text-zinc-950">
                                    Permissions
                                </h3>
                                <p className="mt-1 text-[12px] text-zinc-500">
                                    <span className="tabular-nums">
                                        {grantedCount} of {total} granted
                                    </span>
                                    {' · '}keys follow{' '}
                                    <span className="font-mono">
                                        module.action
                                    </span>
                                </p>
                            </div>
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                                {dirty && (
                                    <p className="flex items-center gap-1.5 text-[12px] font-medium text-zinc-700">
                                        <span
                                            className="size-1.5 rounded-full bg-brand"
                                            aria-hidden
                                        />
                                        Unsaved change
                                    </p>
                                )}
                                <label className="relative block sm:w-64">
                                    <span className="sr-only">
                                        Filter permissions or keys
                                    </span>
                                    <Search
                                        className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400"
                                        aria-hidden
                                    />
                                    <input
                                        className="field h-9 pr-3 pl-9 text-[13px]"
                                        value={filter}
                                        placeholder="Filter permissions or keys"
                                        onChange={(event) =>
                                            setFilter(event.target.value)
                                        }
                                    />
                                </label>
                            </div>
                        </div>
                        <IntakeFlow />
                        {permissionErrors.map((message) => (
                            <AlertText key={message} message={message} />
                        ))}
                        {visibleSections.length === 0 && (
                            <p className="text-[13px] text-zinc-500">
                                No permissions match this filter.
                            </p>
                        )}
                        <div>
                            {visibleSections.map((section) => {
                                const scope = section.chips.map(
                                    (chip) => chip.permission,
                                );
                                const full =
                                    sections
                                        .find((item) => item.id === section.id)
                                        ?.chips.map(
                                            (chip) => chip.permission,
                                        ) ?? scope;
                                const selectedCount = full.filter((name) =>
                                    form.data.permissions.includes(name),
                                ).length;
                                const scopeSelected = scope.filter((name) =>
                                    form.data.permissions.includes(name),
                                ).length;
                                const all =
                                    scope.length > 0 &&
                                    scopeSelected === scope.length;
                                const some = scopeSelected > 0 && !all;

                                return (
                                    <div
                                        key={section.id}
                                        className="grid gap-3 border-b border-zinc-100 py-4 last:border-b-0 sm:grid-cols-[11.5rem_minmax(0,1fr)]"
                                    >
                                        <div>
                                            <h4 className="text-[13px] font-semibold text-zinc-950">
                                                {section.title}
                                            </h4>
                                            <p className="mt-0.5 text-[12px] text-zinc-500 tabular-nums">
                                                {selectedCount} of {full.length}{' '}
                                                granted
                                            </p>
                                            <label className="mt-2 flex items-center gap-2 text-[12px] text-zinc-600">
                                                <Checkbox
                                                    checked={
                                                        all
                                                            ? true
                                                            : some
                                                              ? 'indeterminate'
                                                              : false
                                                    }
                                                    disabled={!canEdit}
                                                    aria-label={`Select all ${section.title} permissions`}
                                                    className="disabled:opacity-100"
                                                    onCheckedChange={(value) =>
                                                        toggleMany(
                                                            scope,
                                                            value === true,
                                                        )
                                                    }
                                                />
                                                Select all
                                            </label>
                                        </div>
                                        <div className="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                            {section.chips.map((chip) => {
                                                const checked =
                                                    form.data.permissions.includes(
                                                        chip.permission,
                                                    );

                                                return (
                                                    <label
                                                        key={chip.permission}
                                                        className={cn(
                                                            'flex min-h-11 items-start gap-2.5 rounded-lg border px-2.5 py-2',
                                                            checked
                                                                ? 'border-blue-200 bg-brand-soft'
                                                                : 'border-zinc-200 bg-white',
                                                            canEdit
                                                                ? 'cursor-pointer hover:border-zinc-300'
                                                                : 'cursor-not-allowed',
                                                        )}
                                                    >
                                                        <Checkbox
                                                            checked={checked}
                                                            disabled={!canEdit}
                                                            aria-label={
                                                                role.system
                                                                    ? `${chip.permission}, locked`
                                                                    : chip.permission
                                                            }
                                                            className="mt-0.5 disabled:opacity-100"
                                                            onCheckedChange={(
                                                                value,
                                                            ) =>
                                                                toggle(
                                                                    chip.permission,
                                                                    value ===
                                                                        true,
                                                                )
                                                            }
                                                        />
                                                        <span className="min-w-0">
                                                            <span className="block text-[13px] font-medium text-zinc-900">
                                                                {chip.label}
                                                            </span>
                                                            <span className="block font-mono text-[11px] break-all text-zinc-500">
                                                                {
                                                                    chip.permission
                                                                }
                                                            </span>
                                                            {chip.hint?.tone ===
                                                            'amber' ? (
                                                                <span className="mt-1 flex items-start gap-1 text-[11px] font-medium text-amber-700">
                                                                    <TriangleAlert
                                                                        className="mt-px size-3 shrink-0"
                                                                        aria-hidden
                                                                    />
                                                                    {
                                                                        chip
                                                                            .hint
                                                                            .text
                                                                    }
                                                                </span>
                                                            ) : (
                                                                chip.hint && (
                                                                    <span className="mt-0.5 block text-[11px] text-zinc-500">
                                                                        {
                                                                            chip
                                                                                .hint
                                                                                .text
                                                                        }
                                                                    </span>
                                                                )
                                                            )}
                                                        </span>
                                                    </label>
                                                );
                                            })}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </form>
            </div>

            {dirty && canEdit && (
                <div
                    data-sticky-footer
                    role="region"
                    aria-label="Unsaved changes"
                    className="fixed inset-x-0 bottom-0 z-30 border-t border-zinc-200 bg-white/95 px-4 py-3 backdrop-blur-sm lg:left-60 lg:px-8"
                >
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-[13px] font-medium text-zinc-900">
                            <span
                                className="mr-2 inline-block size-1.5 rounded-full bg-brand align-middle"
                                aria-hidden
                            />
                            {changeCount} unsaved{' '}
                            {changeCount === 1 ? 'change' : 'changes'} to{' '}
                            {role.name}
                        </p>
                        <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <p className="text-[12px] text-zinc-500">
                                Changes are logged in the audit trail.
                            </p>
                            <div className="flex gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="flex-1 sm:flex-none"
                                    disabled={form.processing}
                                    onClick={discard}
                                >
                                    Discard
                                </Button>
                                <Button
                                    type="submit"
                                    form="role-editor"
                                    className="flex-1 sm:flex-none"
                                    disabled={form.processing}
                                >
                                    {form.processing
                                        ? 'Saving…'
                                        : 'Save changes'}
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            <Dialog open={confirmDelete} onOpenChange={setConfirmDelete}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Delete {role.name}?</DialogTitle>
                        <DialogDescription>
                            This cannot be undone, and the deletion is written
                            to the audit log.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setConfirmDelete(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            onClick={() => {
                                router.delete(destroy.url(role.id), {
                                    preserveScroll: true,
                                    onError: (errors) => {
                                        const message = readError(
                                            errors,
                                            'role',
                                        );

                                        if (message) {
                                            toast.error(message);
                                        }
                                    },
                                });
                            }}
                        >
                            Delete role
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </section>
    );
}

RolesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Roles & Permissions',
            href: index(),
        },
    ],
};
