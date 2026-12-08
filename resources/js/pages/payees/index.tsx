import { router, useForm } from '@inertiajs/react';
import { Coins } from 'lucide-react';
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
import { deactivate, index, reactivate, store, update } from '@/routes/payees';

type PayeeRow = {
    id: string;
    name: string;
    title: string | null;
    address: string | null;
    signatory_name: string | null;
    signatory_designation: string | null;
    payee_type: string | null;
    logo_url: string | null;
    is_active: boolean;
    in_use: boolean;
};

type PayeeType = {
    value: string;
    label: string;
};

const emptyPayee = {
    name: '',
    title: '',
    address: '',
    signatory_name: '',
    signatory_designation: '',
    payee_type: '',
    logo: null as File | null,
    remove_logo: false,
};

type PayeesPageProps = {
    payees: LaravelPaginator<PayeeRow>;
    filters: LookupFilters;
    payeeTypes: PayeeType[];
};

export default function PayeesIndex({
    payees,
    filters,
    payeeTypes,
}: PayeesPageProps) {
    const can = useCan();
    const canView = can('payees.view');
    const canManage = can('payees.manage');
    const [editing, setEditing] = useState<PayeeRow | 'create' | null>(null);
    const [pending, setPending] = useState<PayeeRow | null>(null);
    const [acting, setActing] = useState(false);
    const [savedLogoUrl, setSavedLogoUrl] = useState<string | null>(null);
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);
    const [logoInputKey, setLogoInputKey] = useState(0);
    const form = useForm(emptyPayee);

    function clearPreview(): void {
        setPreviewUrl((current) => {
            if (current !== null) {
                URL.revokeObjectURL(current);
            }

            return null;
        });
    }

    function openCreate(): void {
        form.reset();
        form.clearErrors();
        clearPreview();
        setSavedLogoUrl(null);
        setLogoInputKey((key) => key + 1);
        setEditing('create');
    }

    function openEdit(row: PayeeRow): void {
        form.setData({
            name: row.name,
            title: row.title ?? '',
            address: row.address ?? '',
            signatory_name: row.signatory_name ?? '',
            signatory_designation: row.signatory_designation ?? '',
            payee_type: row.payee_type ?? '',
            logo: null,
            remove_logo: false,
        });
        form.clearErrors();
        clearPreview();
        setSavedLogoUrl(row.logo_url);
        setLogoInputKey((key) => key + 1);
        setEditing(row);
    }

    function submitForm(): void {
        if (!canManage || editing === null) {
            return;
        }

        form.transform((data) => {
            const payload: {
                name: string;
                title: string;
                address: string;
                signatory_name: string;
                signatory_designation: string;
                payee_type: string;
                logo?: File;
                remove_logo?: boolean;
            } = {
                name: data.name,
                title: data.title,
                address: data.address,
                signatory_name: data.signatory_name,
                signatory_designation: data.signatory_designation,
                payee_type: data.payee_type,
            };

            if (data.logo !== null) {
                payload.logo = data.logo;
            }

            if (data.remove_logo) {
                payload.remove_logo = true;
            }

            return payload;
        });

        const options = {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                clearPreview();
                setSavedLogoUrl(null);
                setLogoInputKey((key) => key + 1);
                setEditing(null);
            },
        };

        if (editing === 'create') {
            form.post(store.url(), options);

            return;
        }

        form.put(update.url(editing.id), options);
    }

    function submitAccess(row: PayeeRow): void {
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
                        readError(errors, 'payee') ??
                            'This payee could not be updated.',
                    );
                },
            },
        );
    }

    function typeLabel(value: string | null): string {
        if (value === null || value === '') {
            return '—';
        }

        return payeeTypes.find((type) => type.value === value)?.label ?? value;
    }

    return (
        <>
            <LookupScreen
                title="Payees"
                subtitle="Payees chosen on an intake."
                crumbs={[
                    { title: 'Records', href: index() },
                    { title: 'Payees', href: index() },
                ]}
                icon={Coins}
                resource="payees"
                rows={payees}
                filters={filters}
                canView={canView}
                canManage={canManage}
                newLabel="New payee"
                onCreate={openCreate}
                searchPlaceholder="Search name or signatory"
                searchLabel="Search payees by name or signatory"
                emptyDescription="Add a payee before it can be chosen on an intake."
                getRowLabel={(row) => row.name}
                columns={[
                    {
                        id: 'name',
                        header: 'Name',
                        sortable: true,
                        cell: (row) => (
                            <span className="flex items-center gap-2 font-medium text-zinc-950">
                                {row.logo_url ? (
                                    <img
                                        src={row.logo_url}
                                        alt=""
                                        className="size-8 rounded-md border border-zinc-200 bg-white object-contain p-0.5"
                                    />
                                ) : null}
                                {row.name}
                            </span>
                        ),
                    },
                    {
                        id: 'payee_type',
                        header: 'Type',
                        sortable: true,
                        cell: (row) => (
                            <span className="text-zinc-700">
                                {typeLabel(row.payee_type)}
                            </span>
                        ),
                    },
                    {
                        id: 'signatory_name',
                        header: 'Signatory',
                        cell: (row) => (
                            <span className="text-zinc-700">
                                {row.signatory_name ?? '—'}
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
                title={editing === 'create' ? 'New payee' : 'Edit payee'}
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
                    name="payee_type"
                    label="Type"
                    error={form.errors.payee_type}
                >
                    <select
                        className="field"
                        value={form.data.payee_type}
                        onChange={(event) =>
                            form.setData('payee_type', event.target.value)
                        }
                    >
                        <option value="">None</option>
                        {payeeTypes.map((type) => (
                            <option key={type.value} value={type.value}>
                                {type.label}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField name="title" label="Title" error={form.errors.title}>
                    <input
                        className="field"
                        value={form.data.title}
                        maxLength={255}
                        onChange={(event) =>
                            form.setData('title', event.target.value)
                        }
                    />
                </FormField>
                <FormField
                    name="address"
                    label="Address"
                    error={form.errors.address}
                >
                    <input
                        className="field"
                        value={form.data.address}
                        maxLength={255}
                        onChange={(event) =>
                            form.setData('address', event.target.value)
                        }
                    />
                </FormField>
                <FormField
                    name="signatory_name"
                    label="Signatory name"
                    error={form.errors.signatory_name}
                >
                    <input
                        className="field"
                        value={form.data.signatory_name}
                        maxLength={255}
                        onChange={(event) =>
                            form.setData('signatory_name', event.target.value)
                        }
                    />
                </FormField>
                <FormField
                    name="signatory_designation"
                    label="Signatory designation"
                    error={form.errors.signatory_designation}
                >
                    <input
                        className="field"
                        value={form.data.signatory_designation}
                        maxLength={255}
                        onChange={(event) =>
                            form.setData(
                                'signatory_designation',
                                event.target.value,
                            )
                        }
                    />
                </FormField>
                <FormField
                    name="logo"
                    label="Logo"
                    hint="PNG, JPG, or WebP. Up to 2 MB. Shown on the public partner list."
                    error={form.errors.logo}
                >
                    <input
                        key={logoInputKey}
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        className="block w-full text-sm text-zinc-700 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-zinc-900"
                        onChange={(event) => {
                            const file = event.target.files?.[0] ?? null;

                            setPreviewUrl((current) => {
                                if (current !== null) {
                                    URL.revokeObjectURL(current);
                                }

                                return file === null
                                    ? null
                                    : URL.createObjectURL(file);
                            });
                            form.setData({
                                ...form.data,
                                logo: file,
                                remove_logo: false,
                            });
                        }}
                    />
                </FormField>
                {previewUrl !== null ||
                (savedLogoUrl !== null && !form.data.remove_logo) ? (
                    <img
                        src={previewUrl ?? savedLogoUrl ?? undefined}
                        alt="Logo preview"
                        className="size-11 rounded-lg border border-zinc-200 bg-white object-contain p-1"
                    />
                ) : null}
                {savedLogoUrl !== null && previewUrl === null ? (
                    <label className="flex items-center gap-2 text-sm text-zinc-700">
                        <input
                            type="checkbox"
                            checked={form.data.remove_logo}
                            onChange={(event) =>
                                form.setData(
                                    'remove_logo',
                                    event.target.checked,
                                )
                            }
                        />
                        Remove the current logo
                    </label>
                ) : null}
            </LookupFormDialog>
            <LookupConfirmDialog
                open={pending !== null}
                title={
                    pending?.is_active
                        ? `Deactivate ${pending.name}?`
                        : `Reactivate ${pending?.name ?? 'this payee'}?`
                }
                description={
                    pending?.is_active
                        ? pending.in_use
                            ? 'Intakes use this payee, so it will be marked inactive and kept.'
                            : 'Nothing uses this payee, so it will be removed.'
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

PayeesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Payees',
            href: index(),
        },
    ],
};
