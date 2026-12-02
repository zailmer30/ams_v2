import { Head, Link, useForm } from '@inertiajs/react';
import { FormField } from '@/components/form-field';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useCan } from '@/lib/can';
import { errorsFor } from '@/lib/form-errors';
import { cn } from '@/lib/utils';
import { create, index, store } from '@/routes/users';

type RoleOption = {
    id: string;
    name: string;
    key: string;
    system: boolean;
    description: string | null;
};

export default function CreateUser({ roles }: { roles: RoleOption[] }) {
    const can = useCan();
    const canCreate = can('users.create');
    const form = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        roles: [] as string[],
    });
    const roleMessages = errorsFor(form.errors, 'roles');

    function toggleRole(id: string, enabled: boolean): void {
        form.setData((current) => {
            const next = new Set(current.roles);

            if (enabled) {
                next.add(id);
            } else {
                next.delete(id);
            }

            return { ...current, roles: [...next] };
        });
    }

    return (
        <>
            <Head title="New user" />
            <PageHeader
                title="New user"
                subtitle="The account is verified immediately. Assign one or more roles."
                crumbs={[
                    { title: 'Administration', href: index() },
                    { title: 'Users', href: index() },
                    { title: 'New user', href: create() },
                ]}
            />
            <div className="mx-auto w-full max-w-3xl px-4 py-6 lg:px-8">
                <form
                    className="card space-y-4 p-4 sm:p-5"
                    onSubmit={(event) => {
                        event.preventDefault();

                        if (!canCreate) {
                            return;
                        }

                        form.post(store.url());
                    }}
                >
                    <FormField
                        name="name"
                        label="Name"
                        required
                        error={form.errors.name}
                    >
                        <input
                            className="field"
                            value={form.data.name}
                            autoComplete="name"
                            maxLength={255}
                            disabled={!canCreate}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        name="email"
                        label="Email"
                        required
                        error={form.errors.email}
                    >
                        <input
                            className="field"
                            type="email"
                            value={form.data.email}
                            autoComplete="off"
                            maxLength={255}
                            disabled={!canCreate}
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                        />
                    </FormField>
                    <div className="grid gap-4 md:grid-cols-2">
                        <FormField
                            name="password"
                            label="Password"
                            required
                            error={form.errors.password}
                        >
                            <input
                                className="field"
                                type="password"
                                value={form.data.password}
                                autoComplete="new-password"
                                disabled={!canCreate}
                                onChange={(event) =>
                                    form.setData('password', event.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            name="password_confirmation"
                            label="Confirm password"
                            required
                            error={form.errors.password_confirmation}
                        >
                            <input
                                className="field"
                                type="password"
                                value={form.data.password_confirmation}
                                autoComplete="new-password"
                                disabled={!canCreate}
                                onChange={(event) =>
                                    form.setData(
                                        'password_confirmation',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                    </div>
                    <fieldset className="space-y-2">
                        <legend className="text-[13px] font-medium text-zinc-800">
                            Roles
                        </legend>
                        <div className="grid gap-2 sm:grid-cols-2">
                            {roles.map((role) => {
                                const checked = form.data.roles.includes(
                                    role.id,
                                );

                                return (
                                    <label
                                        key={role.id}
                                        className={cn(
                                            'flex items-start gap-2.5 rounded-lg border px-2.5 py-2',
                                            checked
                                                ? 'border-blue-200 bg-brand-soft'
                                                : 'border-zinc-200 bg-white',
                                            canCreate
                                                ? 'cursor-pointer'
                                                : 'cursor-not-allowed',
                                        )}
                                    >
                                        <Checkbox
                                            checked={checked}
                                            disabled={!canCreate}
                                            aria-label={`Assign ${role.name}`}
                                            className="mt-0.5"
                                            onCheckedChange={(value) =>
                                                toggleRole(
                                                    role.id,
                                                    value === true,
                                                )
                                            }
                                        />
                                        <span className="min-w-0">
                                            <span className="block text-[13px] font-medium text-zinc-900">
                                                {role.name}
                                            </span>
                                            <span className="block font-mono text-[11px] text-zinc-500">
                                                {role.key}
                                            </span>
                                        </span>
                                    </label>
                                );
                            })}
                        </div>
                        {roleMessages.map((message) => (
                            <p
                                key={message}
                                role="alert"
                                className="text-[13px] font-medium text-red-700"
                            >
                                {message}
                            </p>
                        ))}
                    </fieldset>
                    <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button variant="outline" asChild>
                            <Link href={index()}>Cancel</Link>
                        </Button>
                        {canCreate && (
                            <Button type="submit" disabled={form.processing}>
                                Create user
                            </Button>
                        )}
                    </div>
                </form>
            </div>
        </>
    );
}

CreateUser.layout = {
    breadcrumbs: [
        {
            title: 'New user',
            href: create(),
        },
    ],
};
