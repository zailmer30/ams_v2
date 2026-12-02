import { Link, router, useForm } from '@inertiajs/react';
import { Landmark } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { AccountStatus } from '@/components/account-status';
import { FormField } from '@/components/form-field';
import {
    LookupConfirmDialog,
    LookupFormDialog,
    LookupRowMenu,
} from '@/components/lookup-dialog';
import { LookupScreen, type LookupFilters } from '@/components/lookup-screen';
import { useCan } from '@/lib/can';
import { readError } from '@/lib/form-errors';
import type { LaravelPaginator } from '@/lib/paginator';
import {
    deactivate,
    index,
    reactivate,
    show,
    store,
    update,
} from '@/routes/municipalities';

type MunicipalityRow = {
    id: string;
    name: string;
    psgc_code: string | null;
    barangay_count: number;
    is_active: boolean;
    in_use: boolean;
};

type MunicipalitiesPageProps = {
    municipalities: LaravelPaginator<MunicipalityRow>;
    filters: LookupFilters;
};

export default function MunicipalitiesIndex({
    municipalities,
    filters,
}: MunicipalitiesPageProps) {
    const can = useCan();
    const canView = can('municipalities.view');
    const canManage = can('municipalities.manage');
    const [editing, setEditing] = useState<MunicipalityRow | 'create' | null>(
        null,
    );
    const [pending, setPending] = useState<MunicipalityRow | null>(null);
    const [acting, setActing] = useState(false);
    const form = useForm({ name: '', psgc_code: '' });

    function openCreate(): void {
        form.reset();
        form.clearErrors();
        setEditing('create');
    }

    function openEdit(row: MunicipalityRow): void {
        form.setData({
            name: row.name,
            psgc_code: row.psgc_code ?? '',
        });
        form.clearErrors();
        setEditing(row);
    }

    function submitForm(): void {
        if (!canManage || editing === null) {
            return;
        }

        const options = {
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        };

        if (editing === 'create') {
            form.post(store.url(), options);

            return;
        }

        form.put(update.url(editing.id), options);
    }

    function submitAccess(row: MunicipalityRow): void {
        const url = row.is_active
            ? deactivate.url(row.id)
            : reactivate.url(row.id);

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
                        readError(errors, 'municipality') ??
                            'This municipality could not be updated.',
                    );
                },
            },
        );
    }

    return (
        <>
            <LookupScreen
                title="Municipalities"
                subtitle="Cities and municipalities in Davao del Sur, with their barangays."
                crumbs={[
                    { title: 'Records', href: index() },
                    { title: 'Municipalities', href: index() },
                ]}
                icon={Landmark}
                resource="municipalities"
                rows={municipalities}
                filters={filters}
                canView={canView}
                canManage={canManage}
                newLabel="New municipality"
                onCreate={openCreate}
                searchPlaceholder="Search name or PSGC code"
                searchLabel="Search municipalities by name or PSGC code"
                emptyDescription="Add a municipality, then fetch or enter its barangays."
                getRowLabel={(row) => row.name}
                columns={[
                    {
                        id: 'name',
                        header: 'Name',
                        sortable: true,
                        cell: (row) => (
                            <Link
                                href={show.url(row.id)}
                                className="font-medium text-zinc-950 hover:underline"
                            >
                                {row.name}
                            </Link>
                        ),
                    },
                    {
                        id: 'psgc_code',
                        header: 'PSGC code',
                        sortable: true,
                        cell: (row) => (
                            <span className="text-zinc-700 tabular-nums">
                                {row.psgc_code ?? '—'}
                            </span>
                        ),
                    },
                    {
                        id: 'barangays',
                        header: 'Barangays',
                        cell: (row) => (
                            <span className="text-zinc-700 tabular-nums">
                                {row.barangay_count}
                            </span>
                        ),
                    },
                    {
                        id: 'status',
                        header: 'Status',
                        cell: (row) => <AccountStatus active={row.is_active} />,
                    },
                    {
                        id: 'actions',
                        header: 'Actions',
                        className: 'w-16 text-right',
                        cell: (row) =>
                            canManage ? (
                                <LookupRowMenu
                                    label={row.name}
                                    active={row.is_active}
                                    onEdit={() => openEdit(row)}
                                    onDeactivate={() => setPending(row)}
                                    onReactivate={() => setPending(row)}
                                />
                            ) : (
                                <span className="text-zinc-400">—</span>
                            ),
                    },
                ]}
            />
            <LookupFormDialog
                open={editing !== null}
                title={
                    editing === 'create'
                        ? 'New municipality'
                        : 'Edit municipality'
                }
                description="The PSGC code is 10 digits. It is used when fetching barangays."
                submitLabel={editing === 'create' ? 'Create' : 'Save'}
                processing={form.processing}
                onClose={() => {
                    if (!form.processing) {
                        setEditing(null);
                    }
                }}
                onSubmit={submitForm}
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
                        maxLength={255}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                    />
                </FormField>
                <FormField
                    name="psgc_code"
                    label="PSGC code"
                    required
                    error={form.errors.psgc_code}
                >
                    <input
                        className="field"
                        value={form.data.psgc_code}
                        inputMode="numeric"
                        maxLength={10}
                        onChange={(event) =>
                            form.setData('psgc_code', event.target.value)
                        }
                    />
                </FormField>
            </LookupFormDialog>
            <LookupConfirmDialog
                open={pending !== null}
                title={
                    pending?.is_active
                        ? `Deactivate ${pending.name}?`
                        : `Reactivate ${pending?.name ?? 'this municipality'}?`
                }
                description={
                    pending?.is_active
                        ? pending.in_use
                            ? 'This municipality has barangays, so it will be marked inactive and kept.'
                            : 'It has no barangays, so it will be removed.'
                        : 'It will show as active again.'
                }
                confirmLabel={pending?.is_active ? 'Deactivate' : 'Reactivate'}
                destructive={pending?.is_active === true}
                acting={acting}
                onClose={() => setPending(null)}
                onConfirm={() => {
                    if (pending) {
                        submitAccess(pending);
                    }
                }}
            />
        </>
    );
}

MunicipalitiesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Municipalities',
            href: index(),
        },
    ],
};
