import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { AccountStatus } from '@/components/account-status';
import { FlashStatus } from '@/components/flash-status';
import { FormField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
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
import { useCan } from '@/lib/can';
import { errorsFor, readError, sharedErrors } from '@/lib/form-errors';
import { cn } from '@/lib/utils';
import { deactivate, edit, index, reactivate, update } from '@/routes/users';
import { update as updateRoles } from '@/routes/users/roles';

type RoleOption = {
    id: string;
    name: string;
    key: string;
    system: boolean;
    description: string | null;
};

type Account = {
    id: string;
    name: string;
    email: string;
    deactivated_at: string | null;
    roles: { id: string; name: string; system: boolean }[];
};

function sameIds(left: string[], right: string[]): boolean {
    if (left.length !== right.length) {
        return false;
    }

    const rightSet = new Set(right);

    return left.every((id) => rightSet.has(id));
}

export default function EditUser({
    account,
    roles,
    locksSuperAdminRole,
    isSelf,
}: {
    account: Account;
    roles: RoleOption[];
    locksSuperAdminRole: boolean;
    isSelf: boolean;
}) {
    const can = useCan();
    const canEdit = can('users.edit');
    const canDeactivate = can('users.delete');
    const pageErrors = sharedErrors(usePage().props.errors);
    const [confirmAccess, setConfirmAccess] = useState(false);
    const [acting, setActing] = useState(false);
    const active = account.deactivated_at === null;
    const profile = useForm({
        name: account.name,
        email: account.email,
        password: '',
        password_confirmation: '',
    });
    const assignment = useForm({
        roles: account.roles.map((role) => role.id),
    });
    const rolesDirty = !sameIds(
        assignment.data.roles,
        account.roles.map((role) => role.id),
    );
    const roleMessages = [
        ...new Set([
            ...errorsFor(assignment.errors, 'roles'),
            ...errorsFor(pageErrors, 'roles'),
        ]),
    ];
    const userError = readError(assignment.errors, 'user') ?? pageErrors.user;

    useEffect(() => {
        if (window.location.hash !== '#roles') {
            return;
        }

        document.getElementById('roles')?.scrollIntoView({
            block: 'start',
        });
    }, []);

    function toggleRole(role: RoleOption, enabled: boolean): void {
        if (locksSuperAdminRole && role.system && !enabled) {
            return;
        }

        assignment.setData((current) => {
            const next = new Set(current.roles);

            if (enabled) {
                next.add(role.id);
            } else {
                next.delete(role.id);
            }

            return { ...current, roles: [...next] };
        });
    }

    function submitAccess(): void {
        const url = active
            ? deactivate.url(account.id)
            : reactivate.url(account.id);

        router.post(
            url,
            {},
            {
                preserveScroll: true,
                onStart: () => setActing(true),
                onFinish: () => setActing(false),
                onSuccess: () => setConfirmAccess(false),
                onError: (errors) => {
                    toast.error(
                        readError(errors, 'user') ??
                            'This account could not be updated.',
                    );
                },
            },
        );
    }

    return (
        <>
            <Head title={account.name} />
            <PageHeader
                title={account.name}
                subtitle={account.email}
                crumbs={[
                    { title: 'Administration', href: index() },
                    { title: 'Users', href: index() },
                    { title: account.name, href: edit(account.id) },
                ]}
                actions={<AccountStatus active={active} />}
            />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-4 px-4 py-6 lg:px-8">
                <FlashStatus className="space-y-2" />
                {locksSuperAdminRole && (
                    <p className="rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2.5 text-[13px] text-zinc-700">
                        This is the last active Super Admin. That role cannot be
                        removed and the account cannot be deactivated.
                    </p>
                )}

                <form
                    className="card space-y-4 p-4 sm:p-5"
                    onSubmit={(event) => {
                        event.preventDefault();

                        if (!canEdit) {
                            return;
                        }

                        profile.put(update.url(account.id), {
                            preserveScroll: true,
                        });
                    }}
                >
                    <h2 className="text-sm font-semibold text-zinc-950">
                        Profile
                    </h2>
                    <FormField
                        name="name"
                        label="Name"
                        required
                        error={profile.errors.name}
                    >
                        <input
                            className="field"
                            value={profile.data.name}
                            disabled={!canEdit}
                            autoComplete="name"
                            maxLength={255}
                            onChange={(event) =>
                                profile.setData('name', event.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        name="email"
                        label="Email"
                        required
                        error={profile.errors.email}
                    >
                        <input
                            className="field"
                            type="email"
                            value={profile.data.email}
                            disabled={!canEdit}
                            autoComplete="off"
                            maxLength={255}
                            onChange={(event) =>
                                profile.setData('email', event.target.value)
                            }
                        />
                    </FormField>
                    <div className="grid gap-4 md:grid-cols-2">
                        <FormField
                            name="password"
                            label="New password"
                            hint="Leave blank to keep the current password."
                            error={profile.errors.password}
                        >
                            <input
                                className="field"
                                type="password"
                                value={profile.data.password}
                                disabled={!canEdit}
                                autoComplete="new-password"
                                onChange={(event) =>
                                    profile.setData(
                                        'password',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                        <FormField
                            name="password_confirmation"
                            label="Confirm password"
                            error={profile.errors.password_confirmation}
                        >
                            <input
                                className="field"
                                type="password"
                                value={profile.data.password_confirmation}
                                disabled={!canEdit}
                                autoComplete="new-password"
                                onChange={(event) =>
                                    profile.setData(
                                        'password_confirmation',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                    </div>
                    {canEdit && (
                        <div className="flex justify-end">
                            <Button
                                type="submit"
                                disabled={
                                    profile.processing || !profile.isDirty
                                }
                            >
                                Save profile
                            </Button>
                        </div>
                    )}
                </form>

                <form
                    id="roles"
                    className="card scroll-mt-24 space-y-4 p-4 sm:p-5"
                    onSubmit={(event) => {
                        event.preventDefault();

                        if (!canEdit) {
                            return;
                        }

                        assignment.put(updateRoles.url(account.id), {
                            preserveScroll: true,
                            onError: (errors) => {
                                const message =
                                    readError(errors, 'roles') ??
                                    readError(errors, 'user');

                                if (message) {
                                    toast.error(message);
                                }
                            },
                        });
                    }}
                >
                    <div>
                        <h2 className="text-sm font-semibold text-zinc-950">
                            Roles
                        </h2>
                        <p className="mt-1 text-[13px] text-zinc-500">
                            Saved separately from the profile with the role
                            assignment action.
                        </p>
                    </div>
                    <fieldset className="grid gap-2 sm:grid-cols-2">
                        <legend className="sr-only">Assigned roles</legend>
                        {roles.map((role) => {
                            const checked = assignment.data.roles.includes(
                                role.id,
                            );
                            const locked =
                                locksSuperAdminRole && role.system && checked;

                            return (
                                <label
                                    key={role.id}
                                    className={cn(
                                        'flex items-start gap-2.5 rounded-lg border px-2.5 py-2',
                                        checked
                                            ? 'border-blue-200 bg-brand-soft'
                                            : 'border-zinc-200 bg-white',
                                        canEdit && !locked
                                            ? 'cursor-pointer'
                                            : 'cursor-not-allowed',
                                    )}
                                >
                                    <Checkbox
                                        checked={checked}
                                        disabled={!canEdit || locked}
                                        aria-label={`Assign ${role.name}`}
                                        className="mt-0.5 disabled:opacity-100"
                                        onCheckedChange={(value) =>
                                            toggleRole(role, value === true)
                                        }
                                    />
                                    <span className="min-w-0">
                                        <span className="flex flex-wrap items-center gap-1.5">
                                            <span className="text-[13px] font-medium text-zinc-900">
                                                {role.name}
                                            </span>
                                            {role.system && (
                                                <span className="rounded border border-zinc-200 bg-white px-1 text-[10px] leading-4 font-medium text-zinc-500">
                                                    System role
                                                </span>
                                            )}
                                        </span>
                                        <span className="block font-mono text-[11px] text-zinc-500">
                                            {role.key}
                                        </span>
                                        {role.description && (
                                            <span className="mt-0.5 block text-[12px] text-zinc-500">
                                                {role.description}
                                            </span>
                                        )}
                                    </span>
                                </label>
                            );
                        })}
                    </fieldset>
                    {roleMessages.map((message) => (
                        <p
                            key={message}
                            role="alert"
                            className="text-[13px] font-medium text-red-700"
                        >
                            {message}
                        </p>
                    ))}
                    {canEdit && (
                        <div className="flex justify-end">
                            <Button
                                type="submit"
                                disabled={assignment.processing || !rolesDirty}
                            >
                                Save roles
                            </Button>
                        </div>
                    )}
                </form>

                <section className="card space-y-3 p-4 sm:p-5">
                    <h2 className="text-sm font-semibold text-zinc-950">
                        Access
                    </h2>
                    {active && canDeactivate && (
                        <div className="space-y-2">
                            <Button
                                type="button"
                                variant="destructive"
                                disabled={isSelf || locksSuperAdminRole}
                                onClick={() => setConfirmAccess(true)}
                            >
                                Deactivate
                            </Button>
                            {isSelf && (
                                <p className="text-[13px] text-zinc-500">
                                    You cannot deactivate your own account.
                                </p>
                            )}
                        </div>
                    )}
                    {!active && canEdit && (
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setConfirmAccess(true)}
                        >
                            Reactivate
                        </Button>
                    )}
                    {userError && (
                        <p
                            role="alert"
                            className="text-[13px] font-medium text-red-700"
                        >
                            {userError}
                        </p>
                    )}
                    <p className="text-[13px] text-zinc-500">
                        <Link
                            href={index()}
                            className="font-medium text-zinc-800 underline-offset-2 hover:underline"
                        >
                            Back to users
                        </Link>
                    </p>
                </section>
            </div>

            <Dialog open={confirmAccess} onOpenChange={setConfirmAccess}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {active
                                ? `Deactivate ${account.name}?`
                                : `Reactivate ${account.name}?`}
                        </DialogTitle>
                        <DialogDescription>
                            {active
                                ? 'They will be signed out and cannot sign in. The account and its history stay.'
                                : 'They will be able to sign in again. Their history stays on the account.'}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={acting}
                            onClick={() => setConfirmAccess(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            variant={active ? 'destructive' : 'default'}
                            disabled={acting}
                            onClick={submitAccess}
                        >
                            {active ? 'Deactivate' : 'Reactivate'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

EditUser.layout = {
    breadcrumbs: [
        {
            title: 'Users',
            href: index(),
        },
    ],
};
