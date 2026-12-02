import { router, useForm } from '@inertiajs/react';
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
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
import { readError } from '@/lib/form-errors';
import type { LaravelPaginator } from '@/lib/paginator';
import { index } from '@/routes/municipalities';
import {
    deactivate,
    fetch as fetchBarangays,
    reactivate,
    store,
    update,
} from '@/routes/municipalities/barangays';

type Municipality = {
    id: string;
    name: string;
    psgc_code: string | null;
    is_active: boolean;
};

type BarangayRow = {
    id: string;
    name: string;
    psgc_code: string | null;
    is_active: boolean;
    in_use: boolean;
};

type MunicipalityShowProps = {
    municipality: Municipality;
    barangays: LaravelPaginator<BarangayRow>;
    filters: LookupFilters;
};

export default function MunicipalityShow({
    municipality,
    barangays,
    filters,
}: MunicipalityShowProps) {
    const can = useCan();
    const canView = can('municipalities.view');
    const canManage = can('municipalities.manage');
    const [editing, setEditing] = useState<BarangayRow | 'create' | null>(null);
    const [pending, setPending] = useState<BarangayRow | null>(null);
    const [confirmFetch, setConfirmFetch] = useState(false);
    const [acting, setActing] = useState(false);
    const form = useForm({ name: '', psgc_code: '' });
    const canFetch = canManage && (municipality.psgc_code ?? '') !== '';

    function openCreate(): void {
        form.reset();
        form.clearErrors();
        setEditing('create');
    }

    function openEdit(row: BarangayRow): void {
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
            form.post(store.url(municipality.id), options);

            return;
        }

        form.put(
            update.url({ municipality: municipality.id, barangay: editing.id }),
            options,
        );
    }

    function submitAccess(row: BarangayRow): void {
        const url = row.is_active
            ? deactivate.url({
                  municipality: municipality.id,
                  barangay: row.id,
              })
            : reactivate.url({
                  municipality: municipality.id,
                  barangay: row.id,
              });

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
                        readError(errors, 'barangay') ??
                            'This barangay could not be updated.',
                    );
                },
            },
        );
    }

    function submitFetch(): void {
        router.post(
            fetchBarangays.url(municipality.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setActing(true),
                onFinish: () => setActing(false),
                onSuccess: () => setConfirmFetch(false),
                onError: (errors) => {
                    toast.error(
                        readError(errors, 'psgc') ??
                            'Barangays could not be fetched.',
                    );
                },
            },
        );
    }

    return (
        <>
            <LookupScreen
                title={municipality.name}
                subtitle={
                    municipality.psgc_code
                        ? `PSGC ${municipality.psgc_code}. Barangays for this municipality.`
                        : 'Add a PSGC code on the municipality before fetching barangays.'
                }
                crumbs={[
                    { title: 'Records', href: index() },
                    { title: 'Municipalities', href: index() },
                    { title: municipality.name, href: index() },
                ]}
                icon={Landmark}
                resource="barangays"
                rows={barangays}
                filters={filters}
                canView={canView}
                canManage={canManage}
                newLabel="New barangay"
                onCreate={openCreate}
                searchPlaceholder="Search name or PSGC code"
                searchLabel="Search barangays by name or PSGC code"
                noun="barangays"
                emptyDescription="Add a barangay or fetch the list from PSGC."
                getRowLabel={(row) => row.name}
                before={
                    canFetch ? (
                        <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-[13px] text-zinc-500">
                                Fetch updates barangays by PSGC code.
                                Deactivated barangays stay deactivated.
                            </p>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setConfirmFetch(true)}
                            >
                                Fetch from PSGC
                            </Button>
                        </div>
                    ) : undefined
                }
                columns={[
                    {
                        id: 'name',
                        header: 'Name',
                        sortable: true,
                        cell: (row) => (
                            <span className="font-medium text-zinc-950">
                                {row.name}
                            </span>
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
                title={editing === 'create' ? 'New barangay' : 'Edit barangay'}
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
                        : `Reactivate ${pending?.name ?? 'this barangay'}?`
                }
                description={
                    pending?.is_active
                        ? pending.in_use
                            ? 'Clients or intakes use this barangay, so it will be marked inactive and kept.'
                            : 'Nothing uses this barangay, so it will be removed.'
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
            <LookupConfirmDialog
                open={confirmFetch}
                title={`Fetch barangays for ${municipality.name}?`}
                description="Barangays are matched by PSGC code. Names update. Deactivated and removed barangays stay that way."
                confirmLabel="Fetch"
                acting={acting}
                onClose={() => setConfirmFetch(false)}
                onConfirm={submitFetch}
            />
        </>
    );
}

MunicipalityShow.layout = {
    breadcrumbs: [
        {
            title: 'Municipalities',
            href: index(),
        },
    ],
};
