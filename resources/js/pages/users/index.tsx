import { Head, Link, router, usePage } from '@inertiajs/react';
import { MoreHorizontal, Plus, Search, Users } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { AccountStatus } from '@/components/account-status';
import { DataTable, useServerLoading } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { FlashStatus } from '@/components/flash-status';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useSlashFocus } from '@/hooks/use-slash-focus';
import { useCan } from '@/lib/can';
import { readError, sharedErrors } from '@/lib/form-errors';
import { paginatorMeta, type LaravelPaginator } from '@/lib/paginator';
import { create, deactivate, edit, index, reactivate } from '@/routes/users';

type UserRow = {
    id: number;
    name: string;
    email: string;
    deactivated_at: string | null;
    roles: { id: number; name: string; system: boolean }[];
};

type UsersPageProps = {
    users: LaravelPaginator<UserRow>;
    filters: {
        search: string;
        role: string;
        status: string;
        per_page: number;
    };
    roles: {
        id: number | string;
        name: string;
        key: string;
        system: boolean;
        description: string | null;
    }[];
};

export default function UsersIndex({ users, filters }: UsersPageProps) {
    const can = useCan();
    const canView = can('users.view');
    const canCreate = can('users.create');
    const canEdit = can('users.edit');
    const canDeactivate = can('users.delete');
    const page = usePage();
    const selfId = page.props.auth.user?.id;
    const userError = sharedErrors(page.props.errors).user;
    const loading = useServerLoading();
    const searchRef = useRef<HTMLInputElement>(null);
    const [search, setSearch] = useState(filters.search);
    const [pending, setPending] = useState<UserRow | null>(null);
    const [acting, setActing] = useState(false);

    useSlashFocus(searchRef);

    useEffect(() => {
        if (document.activeElement === searchRef.current) {
            return;
        }

        setSearch(filters.search);
    }, [filters.search]);

    useEffect(() => {
        const handle = window.setTimeout(() => {
            if (search.trim() === filters.search) {
                return;
            }

            const next = search.trim();

            router.get(
                index.url({
                    query: next === '' ? {} : { search: next },
                }),
                {},
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                },
            );
        }, 300);

        return () => window.clearTimeout(handle);
    }, [search, filters.search]);

    function submitAccess(user: UserRow): void {
        const restoring = user.deactivated_at !== null;
        const url = restoring
            ? reactivate.url(user.id)
            : deactivate.url(user.id);

        router.post(
            url,
            {},
            {
                preserveScroll: true,
                onStart: () => setActing(true),
                onFinish: () => setActing(false),
                onSuccess: () => setPending(null),
                onError: (errors) => {
                    toast.error(
                        readError(errors, 'user') ??
                            'This account could not be updated.',
                    );
                },
            },
        );
    }

    if (!canView) {
        return (
            <>
                <Head title="Users" />
                <PageHeader title="Users" />
                <div className="px-4 py-6 lg:px-8">
                    <div className="card">
                        <EmptyState
                            icon={Users}
                            title="No access"
                            description="You don't have permission to view users."
                        />
                    </div>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title="Users" />
            <PageHeader
                title="Users"
                subtitle="Staff accounts. Deactivating a user keeps their history and removes their access."
                crumbs={[
                    { title: 'Administration', href: index() },
                    { title: 'Users', href: index() },
                ]}
                actions={
                    canCreate ? (
                        <Button asChild>
                            <Link href={create.url()}>
                                <Plus />
                                New user
                            </Link>
                        </Button>
                    ) : undefined
                }
            />
            <div className="space-y-4 px-4 py-6 lg:px-8">
                <FlashStatus className="space-y-2" />
                {userError && (
                    <p
                        role="alert"
                        className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[13px] font-medium text-red-700"
                    >
                        {userError}
                    </p>
                )}
                <DataTable
                    caption="Staff accounts"
                    rows={users.data}
                    meta={paginatorMeta(users)}
                    loading={loading}
                    getRowLabel={(user) => user.name}
                    onPageChange={(nextPage) => {
                        const query: Record<string, string | number> = {
                            page: nextPage,
                        };

                        if (filters.search !== '') {
                            query.search = filters.search;
                        }

                        router.get(
                            index.url({ query }),
                            {},
                            {
                                preserveState: true,
                                preserveScroll: true,
                            },
                        );
                    }}
                    empty={{
                        title:
                            filters.search === ''
                                ? 'No users yet'
                                : 'No users match this search',
                        description:
                            filters.search === ''
                                ? 'Create a staff account to give someone access.'
                                : 'Try a different name or email.',
                        actions: canCreate ? (
                            <Button asChild>
                                <Link href={create.url()}>New user</Link>
                            </Button>
                        ) : undefined,
                    }}
                    toolbar={
                        <form
                            className="border-b border-zinc-200 p-3"
                            onSubmit={(event) => {
                                event.preventDefault();
                                const next = search.trim();

                                router.get(
                                    index.url({
                                        query:
                                            next === '' ? {} : { search: next },
                                    }),
                                    {},
                                    {
                                        preserveState: true,
                                        preserveScroll: true,
                                        replace: true,
                                    },
                                );
                            }}
                        >
                            <label className="relative block max-w-md">
                                <span className="sr-only">
                                    Search users by name or email
                                </span>
                                <Search
                                    className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400"
                                    aria-hidden
                                />
                                <input
                                    ref={searchRef}
                                    className="field h-9 pr-3 pl-9 text-[13px]"
                                    value={search}
                                    placeholder="Search name or email"
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                />
                            </label>
                        </form>
                    }
                    columns={[
                        {
                            id: 'name',
                            header: 'Name',
                            cell: (user) =>
                                canEdit ? (
                                    <Link
                                        href={edit.url(user.id)}
                                        className="font-medium text-zinc-950 hover:underline"
                                    >
                                        {user.name}
                                    </Link>
                                ) : (
                                    <span className="font-medium text-zinc-950">
                                        {user.name}
                                    </span>
                                ),
                        },
                        {
                            id: 'email',
                            header: 'Email',
                            cell: (user) => (
                                <span className="break-all text-zinc-700">
                                    {user.email}
                                </span>
                            ),
                        },
                        {
                            id: 'roles',
                            header: 'Roles',
                            cell: (user) =>
                                user.roles.length === 0 ? (
                                    <span className="text-zinc-400">None</span>
                                ) : (
                                    <span className="flex flex-wrap justify-end gap-1 md:justify-start">
                                        {user.roles.map((role) => (
                                            <span
                                                key={role.id}
                                                className="inline-flex items-center rounded-md border border-zinc-200 bg-white px-1.5 py-0.5 text-[12px] text-zinc-800"
                                            >
                                                {role.name}
                                            </span>
                                        ))}
                                    </span>
                                ),
                        },
                        {
                            id: 'status',
                            header: 'Status',
                            cell: (user) => (
                                <AccountStatus
                                    active={user.deactivated_at === null}
                                />
                            ),
                        },
                        {
                            id: 'actions',
                            header: 'Actions',
                            className: 'w-16 text-right',
                            cell: (user) => {
                                const active = user.deactivated_at === null;
                                const isSelf = user.id === selfId;
                                const showDeactivate =
                                    canDeactivate && active && !isSelf;
                                const showReactivate = canEdit && !active;

                                if (
                                    !canEdit &&
                                    !showDeactivate &&
                                    !showReactivate
                                ) {
                                    return (
                                        <span className="text-zinc-400">—</span>
                                    );
                                }

                                return (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger
                                            className="inline-flex size-8 items-center justify-center rounded-md text-zinc-600 hover:bg-zinc-100"
                                            aria-label={`Actions for ${user.name}`}
                                        >
                                            <MoreHorizontal className="size-4" />
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            {canEdit && (
                                                <DropdownMenuItem
                                                    onSelect={() =>
                                                        router.visit(
                                                            edit.url(user.id),
                                                        )
                                                    }
                                                >
                                                    Edit profile
                                                </DropdownMenuItem>
                                            )}
                                            {canEdit && (
                                                <DropdownMenuItem
                                                    onSelect={() =>
                                                        router.visit(
                                                            `${edit.url(user.id)}#roles`,
                                                        )
                                                    }
                                                >
                                                    Assign roles
                                                </DropdownMenuItem>
                                            )}
                                            {showDeactivate && (
                                                <DropdownMenuItem
                                                    variant="destructive"
                                                    onSelect={() =>
                                                        setPending(user)
                                                    }
                                                >
                                                    Deactivate
                                                </DropdownMenuItem>
                                            )}
                                            {showReactivate && (
                                                <DropdownMenuItem
                                                    onSelect={() =>
                                                        setPending(user)
                                                    }
                                                >
                                                    Reactivate
                                                </DropdownMenuItem>
                                            )}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                );
                            },
                        },
                    ]}
                />
            </div>

            <Dialog
                open={pending !== null}
                onOpenChange={(open) => {
                    if (!open && !acting) {
                        setPending(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {pending?.deactivated_at
                                ? `Reactivate ${pending.name}?`
                                : `Deactivate ${pending?.name ?? 'this user'}?`}
                        </DialogTitle>
                        <DialogDescription>
                            {pending?.deactivated_at
                                ? 'They will be able to sign in again. Their history stays on the account.'
                                : 'They will be signed out and cannot sign in. The account and its history stay.'}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={acting}
                            onClick={() => setPending(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            variant={
                                pending?.deactivated_at
                                    ? 'default'
                                    : 'destructive'
                            }
                            disabled={acting || pending === null}
                            onClick={() => {
                                if (pending) {
                                    submitAccess(pending);
                                }
                            }}
                        >
                            {pending?.deactivated_at
                                ? 'Reactivate'
                                : 'Deactivate'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Users',
            href: index(),
        },
    ],
};
