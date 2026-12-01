import { Head, Link, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/lib/can';
import { create, index } from '@/routes/users';

type UserRow = {
    id: number;
    name: string;
    email: string;
    deactivated_at: string | null;
    roles: { id: number; name: string; system: boolean }[];
};

type UsersPageProps = {
    users: {
        data: UserRow[];
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: {
        search: string;
    };
};

export default function UsersIndex({ users, filters }: UsersPageProps) {
    const can = useCan();
    const search = useForm({ search: filters.search });

    return (
        <>
            <Head title="Users" />
            <div className="flex flex-col gap-6 p-4 lg:p-8">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Users"
                        description="Staff accounts. Deactivating a user keeps their history and removes their access."
                    />
                    {can('users.create') && (
                        <Button asChild>
                            <Link href={create()}>New user</Link>
                        </Button>
                    )}
                </div>

                <form
                    className="flex max-w-md gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        search.get(index.url(), { preserveState: true });
                    }}
                >
                    <Input
                        value={search.data.search}
                        onChange={(event) =>
                            search.setData('search', event.target.value)
                        }
                        placeholder="Search name or email"
                        aria-label="Search users"
                    />
                    <Button type="submit" variant="outline">
                        Search
                    </Button>
                </form>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Name</th>
                                <th className="px-4 py-3">Email</th>
                                <th className="px-4 py-3">Roles</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {users.data.map((user) => (
                                <tr key={user.id} className="border-b">
                                    <td className="px-4 py-3 font-medium">
                                        {user.name}
                                    </td>
                                    <td className="px-4 py-3">{user.email}</td>
                                    <td className="px-4 py-3">
                                        {user.roles
                                            .map((role) => role.name)
                                            .join(', ') || 'None'}
                                    </td>
                                    <td className="px-4 py-3">
                                        {user.deactivated_at
                                            ? 'Deactivated'
                                            : 'Active'}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {can('users.edit') && (
                                            <Link
                                                href={`/users/${user.id}/edit`}
                                                className="text-sm underline"
                                            >
                                                Edit
                                            </Link>
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {users.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        No users match this search.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>

                <div className="flex flex-wrap gap-2">
                    {users.links.map((link) =>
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
                                className="rounded-md border px-3 py-1 text-sm text-muted-foreground"
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ),
                    )}
                </div>
            </div>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [
        { title: 'Administration', href: index() },
        { title: 'Users', href: index() },
    ],
};
