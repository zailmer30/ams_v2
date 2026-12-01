import { Head, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index, store } from '@/routes/users';

type RoleOption = {
    id: number;
    name: string;
    key: string;
    system: boolean;
    description: string | null;
};

export default function CreateUser({ roles }: { roles: RoleOption[] }) {
    const form = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        roles: [] as number[],
    });

    function toggleRole(id: number, enabled: boolean): void {
        form.setData(
            'roles',
            enabled
                ? [...form.data.roles, id]
                : form.data.roles.filter((roleId) => roleId !== id),
        );
    }

    return (
        <>
            <Head title="New user" />
            <div className="mx-auto flex max-w-2xl flex-col gap-6 p-4 lg:p-8">
                <Heading
                    title="New user"
                    description="The account is verified immediately. Assign one or more roles."
                />
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(store.url());
                    }}
                >
                    <div className="grid gap-2">
                        <Label htmlFor="name">Name</Label>
                        <Input
                            id="name"
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            required
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="email">Email</Label>
                        <Input
                            id="email"
                            type="email"
                            value={form.data.email}
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                            required
                        />
                        <InputError message={form.errors.email} />
                    </div>
                    <div className="grid gap-2 md:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="password">Password</Label>
                            <Input
                                id="password"
                                type="password"
                                value={form.data.password}
                                onChange={(event) =>
                                    form.setData('password', event.target.value)
                                }
                                required
                            />
                            <InputError message={form.errors.password} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Confirm password
                            </Label>
                            <Input
                                id="password_confirmation"
                                type="password"
                                value={form.data.password_confirmation}
                                onChange={(event) =>
                                    form.setData(
                                        'password_confirmation',
                                        event.target.value,
                                    )
                                }
                                required
                            />
                        </div>
                    </div>
                    <fieldset className="space-y-2">
                        <legend className="text-sm font-medium">Roles</legend>
                        {roles.map((role) => (
                            <label
                                key={role.id}
                                className="flex items-center gap-2 text-sm"
                            >
                                <input
                                    type="checkbox"
                                    checked={form.data.roles.includes(role.id)}
                                    onChange={(event) =>
                                        toggleRole(
                                            role.id,
                                            event.target.checked,
                                        )
                                    }
                                />
                                <span>
                                    {role.name}
                                    <span className="ml-2 text-muted-foreground">
                                        {role.key}
                                    </span>
                                </span>
                            </label>
                        ))}
                        <InputError message={form.errors.roles} />
                    </fieldset>
                    <Button type="submit" disabled={form.processing}>
                        Create user
                    </Button>
                </form>
            </div>
        </>
    );
}

CreateUser.layout = {
    breadcrumbs: [
        { title: 'Users', href: index() },
        { title: 'New user', href: create() },
    ],
};
