import { Head, Link, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCan } from '@/lib/can';
import { index as auditIndex } from '@/routes/audit';
import { destroy, index, store, update } from '@/routes/roles';

function readError(errors: object, field: string): string | undefined {
    const value = Object.getOwnPropertyDescriptor(errors, field)?.value;

    return typeof value === 'string' ? value : undefined;
}

type RoleSummary = {
    id: number;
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
    selectedRoleId: number | null;
    modules: ModuleRow[];
    actions: string[];
    granted: string[];
};

export default function RolesIndex({
    roles,
    selectedRoleId,
    modules,
    actions,
    granted,
}: RolesPageProps) {
    const can = useCan();
    const selected = roles.find((role) => role.id === selectedRoleId) ?? null;
    const createForm = useForm({
        name: '',
        description: '',
        permissions: [] as string[],
    });

    return (
        <>
            <Head title="Roles & Permissions" />
            <div className="flex flex-col gap-6 p-4 lg:p-8">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Roles & Permissions"
                        description="Decide what each role can see and do. Users get the permissions of every role they hold."
                    />
                    {can('audit.view') && (
                        <Button variant="outline" asChild>
                            <Link href={auditIndex()}>Audit log</Link>
                        </Button>
                    )}
                </div>

                <div className="grid items-start gap-6 lg:grid-cols-[20rem_1fr]">
                    <section className="rounded-xl border p-4">
                        <div className="mb-3 flex items-center justify-between">
                            <h2 className="font-medium">
                                Roles {roles.length}
                            </h2>
                        </div>
                        <ul className="space-y-1">
                            {roles.map((role) => (
                                <li key={role.id}>
                                    <Link
                                        href={index.url({
                                            query: { role: role.id },
                                        })}
                                        className={`block rounded-md px-3 py-2 text-sm ${role.id === selected?.id ? 'bg-muted' : 'hover:bg-muted/60'}`}
                                    >
                                        <span className="font-medium">
                                            {role.name}
                                        </span>
                                        {role.system && (
                                            <span className="ml-2 text-xs text-muted-foreground">
                                                System role
                                            </span>
                                        )}
                                        <span className="mt-0.5 block text-xs text-muted-foreground">
                                            {role.user_count} users · {role.key}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>

                        {can('roles.create') && (
                            <form
                                className="mt-4 space-y-3 border-t pt-4"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    createForm.post(store.url());
                                }}
                            >
                                <Label htmlFor="new-role-name">New role</Label>
                                <Input
                                    id="new-role-name"
                                    value={createForm.data.name}
                                    onChange={(event) =>
                                        createForm.setData(
                                            'name',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Role name"
                                />
                                <InputError message={createForm.errors.name} />
                                <Button
                                    type="submit"
                                    disabled={createForm.processing}
                                >
                                    Create role
                                </Button>
                            </form>
                        )}
                    </section>

                    {selected && (
                        <RoleEditor
                            key={selected.id}
                            role={selected}
                            modules={modules}
                            actions={actions}
                            granted={granted}
                        />
                    )}
                </div>
            </div>
        </>
    );
}

function RoleEditor({
    role,
    modules,
    actions,
    granted,
}: {
    role: RoleSummary;
    modules: ModuleRow[];
    actions: string[];
    granted: string[];
}) {
    const can = useCan();
    const form = useForm({
        name: role.name,
        description: role.description ?? '',
        permissions: granted,
    });
    const total = modules.reduce(
        (count, module) => count + module.actions.length,
        0,
    );

    function toggle(permission: string, enabled: boolean): void {
        const next = enabled
            ? [...form.data.permissions, permission]
            : form.data.permissions.filter((item) => item !== permission);

        form.setData('permissions', Array.from(new Set(next)));
    }

    function toggleModule(module: ModuleRow, enabled: boolean): void {
        const names = module.actions.map((action) => `${module.key}.${action}`);
        const remaining = form.data.permissions.filter(
            (permission) => !names.includes(permission),
        );

        form.setData(
            'permissions',
            enabled ? [...remaining, ...names] : remaining,
        );
    }

    return (
        <section className="space-y-4 rounded-xl border p-4">
            {role.system && (
                <p className="rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-950">
                    Super Admin always has all permissions and cannot be edited
                    or deleted.
                </p>
            )}

            <form
                className="space-y-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.put(update.url(role.id), { preserveScroll: true });
                }}
            >
                <div className="grid gap-4 md:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="role-name">Role name</Label>
                        <Input
                            id="role-name"
                            value={form.data.name}
                            disabled={role.system}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                        <InputError message={form.errors.name} />
                        <InputError message={readError(form.errors, 'role')} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="role-description">Description</Label>
                        <textarea
                            id="role-description"
                            className="min-h-20 rounded-md border bg-background px-3 py-2 text-sm"
                            value={form.data.description}
                            disabled={role.system}
                            onChange={(event) =>
                                form.setData('description', event.target.value)
                            }
                        />
                        <p className="text-xs text-muted-foreground">
                            Key: {role.key}
                        </p>
                    </div>
                </div>

                <p className="text-sm text-muted-foreground">
                    {form.data.permissions.length} of {total} granted · keys
                    follow module.action. Draft → submit → For review → approve
                    → Approved → release → Released. For review → return →
                    Returned, and a remark is required.
                </p>

                <div className="overflow-x-auto">
                    <table className="w-full min-w-[48rem] text-left text-sm">
                        <thead>
                            <tr className="border-b text-xs tracking-wide text-muted-foreground uppercase">
                                <th className="py-2 pr-3">Module</th>
                                <th className="px-2 py-2">All</th>
                                {actions.map((action) => (
                                    <th key={action} className="px-2 py-2">
                                        {action}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {modules.map((module) => {
                                const names = module.actions.map(
                                    (action) => `${module.key}.${action}`,
                                );
                                const allChecked = names.every((name) =>
                                    form.data.permissions.includes(name),
                                );

                                return (
                                    <tr key={module.key} className="border-b">
                                        <td className="py-2 pr-3">
                                            <div className="font-medium">
                                                {module.label}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {module.key}.*
                                            </div>
                                        </td>
                                        <td className="px-2 py-2">
                                            <input
                                                type="checkbox"
                                                checked={allChecked}
                                                disabled={role.system}
                                                aria-label={`All ${module.label} permissions`}
                                                onChange={(event) =>
                                                    toggleModule(
                                                        module,
                                                        event.target.checked,
                                                    )
                                                }
                                            />
                                        </td>
                                        {actions.map((action) => {
                                            const permission = `${module.key}.${action}`;
                                            const applies =
                                                module.actions.includes(action);

                                            return (
                                                <td
                                                    key={action}
                                                    className="px-2 py-2"
                                                >
                                                    {applies ? (
                                                        <input
                                                            type="checkbox"
                                                            checked={form.data.permissions.includes(
                                                                permission,
                                                            )}
                                                            disabled={
                                                                role.system
                                                            }
                                                            aria-label={
                                                                permission
                                                            }
                                                            onChange={(event) =>
                                                                toggle(
                                                                    permission,
                                                                    event.target
                                                                        .checked,
                                                                )
                                                            }
                                                        />
                                                    ) : (
                                                        <span className="text-muted-foreground">
                                                            —
                                                        </span>
                                                    )}
                                                </td>
                                            );
                                        })}
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>

                {!role.system && can('roles.edit') && (
                    <div className="flex items-center justify-end gap-3 border-t pt-4">
                        <span className="text-sm text-muted-foreground">
                            Changes are logged in the audit trail.
                        </span>
                        <Button type="submit" disabled={form.processing}>
                            Save changes
                        </Button>
                    </div>
                )}
            </form>

            {!role.system && can('roles.delete') && (
                <Button
                    type="button"
                    variant="destructive"
                    onClick={() => {
                        if (confirm(`Delete the ${role.name} role?`)) {
                            form.delete(destroy.url(role.id));
                        }
                    }}
                >
                    Delete role
                </Button>
            )}
        </section>
    );
}

RolesIndex.layout = {
    breadcrumbs: [
        { title: 'Administration', href: index() },
        { title: 'Roles & Permissions', href: index() },
    ],
};
