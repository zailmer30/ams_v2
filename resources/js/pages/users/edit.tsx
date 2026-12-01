import { Head, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { deactivate, index, reactivate, update } from '@/routes/users';
import { update as updateRoles } from '@/routes/users/roles';

function readError(errors: object, field: string): string | undefined {
    const value = Object.getOwnPropertyDescriptor(errors, field)?.value;

    return typeof value === 'string' ? value : undefined;
}

type RoleOption = {
    id: number;
    name: string;
    key: string;
    system: boolean;
    description: string | null;
};

type Account = {
    id: number;
    name: string;
    email: string;
    deactivated_at: string | null;
    roles: { id: number; name: string; system: boolean }[];
};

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
    const profile = useForm({
        name: account.name,
        email: account.email,
        password: '',
        password_confirmation: '',
    });
    const assignment = useForm({
        roles: account.roles.map((role) => role.id),
    });

    function toggleRole(role: RoleOption, enabled: boolean): void {
        if (locksSuperAdminRole && role.system && !enabled) {
            return;
        }

        assignment.setData(
            'roles',
            enabled
                ? [...assignment.data.roles, role.id]
                : assignment.data.roles.filter((id) => id !== role.id),
        );
    }

    return (
        <>
            <Head title={account.name} />
            <div className="mx-auto flex max-w-2xl flex-col gap-8 p-4 lg:p-8">
                <Heading
                    title={account.name}
                    description={
                        account.deactivated_at
                            ? 'This account is deactivated.'
                            : 'Update the profile, then assign roles. Both changes are saved separately.'
                    }
                />

                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        profile.put(update.url(account.id));
                    }}
                >
                    <h2 className="font-medium">Profile</h2>
                    <div className="grid gap-2">
                        <Label htmlFor="name">Name</Label>
                        <Input
                            id="name"
                            value={profile.data.name}
                            onChange={(event) =>
                                profile.setData('name', event.target.value)
                            }
                        />
                        <InputError message={profile.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="email">Email</Label>
                        <Input
                            id="email"
                            type="email"
                            value={profile.data.email}
                            onChange={(event) =>
                                profile.setData('email', event.target.value)
                            }
                        />
                        <InputError message={profile.errors.email} />
                    </div>
                    <div className="grid gap-4 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="password">
                                New password (optional)
                            </Label>
                            <Input
                                id="password"
                                type="password"
                                value={profile.data.password}
                                onChange={(event) =>
                                    profile.setData(
                                        'password',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={profile.errors.password} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Confirm password
                            </Label>
                            <Input
                                id="password_confirmation"
                                type="password"
                                value={profile.data.password_confirmation}
                                onChange={(event) =>
                                    profile.setData(
                                        'password_confirmation',
                                        event.target.value,
                                    )
                                }
                            />
                        </div>
                    </div>
                    <Button type="submit" disabled={profile.processing}>
                        Save profile
                    </Button>
                </form>

                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        assignment.put(updateRoles.url(account.id), {
                            preserveScroll: true,
                        });
                    }}
                >
                    <h2 className="font-medium">Roles</h2>
                    {locksSuperAdminRole && (
                        <p className="text-sm text-amber-800">
                            This is the last active Super Admin. That role
                            cannot be removed and the account cannot be
                            deactivated.
                        </p>
                    )}
                    <fieldset className="space-y-2">
                        {roles.map((role) => {
                            const locked =
                                locksSuperAdminRole &&
                                role.system &&
                                assignment.data.roles.includes(role.id);

                            return (
                                <label
                                    key={role.id}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        checked={assignment.data.roles.includes(
                                            role.id,
                                        )}
                                        disabled={locked}
                                        onChange={(event) =>
                                            toggleRole(
                                                role,
                                                event.target.checked,
                                            )
                                        }
                                    />
                                    <span>{role.name}</span>
                                </label>
                            );
                        })}
                        <InputError
                            message={readError(assignment.errors, 'roles')}
                        />
                        <InputError
                            message={readError(assignment.errors, 'user')}
                        />
                    </fieldset>
                    <Button type="submit" disabled={assignment.processing}>
                        Save roles
                    </Button>
                </form>

                <div className="border-t pt-4">
                    {account.deactivated_at ? (
                        <Button
                            type="button"
                            variant="outline"
                            disabled={assignment.processing}
                            onClick={() =>
                                assignment.post(reactivate.url(account.id))
                            }
                        >
                            Reactivate
                        </Button>
                    ) : (
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={
                                isSelf ||
                                locksSuperAdminRole ||
                                assignment.processing
                            }
                            onClick={() => {
                                if (
                                    confirm(
                                        `Deactivate ${account.name}? They will be signed out and cannot sign in.`,
                                    )
                                ) {
                                    assignment.post(deactivate.url(account.id));
                                }
                            }}
                        >
                            Deactivate
                        </Button>
                    )}
                    {isSelf && (
                        <p className="mt-2 text-sm text-muted-foreground">
                            You cannot deactivate your own account.
                        </p>
                    )}
                    <InputError
                        message={readError(assignment.errors, 'user')}
                    />
                </div>
            </div>
        </>
    );
}

EditUser.layout = {
    breadcrumbs: [
        { title: 'Users', href: index() },
        { title: 'Edit', href: index() },
    ],
};
