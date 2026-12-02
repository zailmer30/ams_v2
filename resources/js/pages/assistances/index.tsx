import { router, useForm } from '@inertiajs/react';
import { Handshake } from 'lucide-react';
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
    store,
    update,
} from '@/routes/assistances';

type AssistanceRow = {
    id: string;
    name: string;
    slug: string;
    description: string | null;
    problem_presented: string;
    is_active: boolean;
    in_use: boolean;
};

type DescriptionOption = {
    value: string;
    label: string;
};

type AssistancesPageProps = {
    assistances: LaravelPaginator<AssistanceRow>;
    filters: LookupFilters;
    descriptionOptions: DescriptionOption[];
};

export default function AssistancesIndex({
    assistances,
    filters,
    descriptionOptions,
}: AssistancesPageProps) {
    const can = useCan();
    const canView = can('assistances.view');
    const canManage = can('assistances.manage');
    const [editing, setEditing] = useState<AssistanceRow | 'create' | null>(
        null,
    );
    const [pending, setPending] = useState<AssistanceRow | null>(null);
    const [acting, setActing] = useState(false);
    const form = useForm({
        name: '',
        description: '',
        problem_presented: '',
    });

    function openCreate(): void {
        form.reset();
        form.clearErrors();
        setEditing('create');
    }

    function openEdit(row: AssistanceRow): void {
        form.setData({
            name: row.name,
            description: row.description ?? '',
            problem_presented: row.problem_presented,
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

    function submitAccess(row: AssistanceRow): void {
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
                        readError(errors, 'assistance') ??
                            'This assistance could not be updated.',
                    );
                },
            },
        );
    }

    function labelFor(value: string | null): string {
        if (value === null || value === '') {
            return '—';
        }

        return (
            descriptionOptions.find((option) => option.value === value)
                ?.label ?? value
        );
    }

    return (
        <>
            <LookupScreen
                title="Assistances"
                subtitle="Assistance types and the assessment text used on intakes."
                crumbs={[
                    { title: 'Records', href: index() },
                    { title: 'Assistances', href: index() },
                ]}
                icon={Handshake}
                resource="assistances"
                rows={assistances}
                filters={filters}
                canView={canView}
                canManage={canManage}
                newLabel="New assistance"
                onCreate={openCreate}
                searchPlaceholder="Search name or description"
                searchLabel="Search assistances by name or description"
                emptyDescription="Add an assistance type before encoding intakes."
                getRowLabel={(row) => row.name}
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
                        id: 'description',
                        header: 'Description',
                        sortable: true,
                        cell: (row) => (
                            <span className="text-zinc-700">
                                {labelFor(row.description)}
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
                    editing === 'create' ? 'New assistance' : 'Edit assistance'
                }
                description="The assessment text keeps $gender, $relationship, and $bill for later."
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
                    name="description"
                    label="Description"
                    error={form.errors.description}
                >
                    <select
                        className="field"
                        value={form.data.description}
                        onChange={(event) =>
                            form.setData('description', event.target.value)
                        }
                    >
                        <option value="">None</option>
                        {descriptionOptions.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </FormField>
                <FormField
                    name="problem_presented"
                    label="Assessment text"
                    required
                    error={form.errors.problem_presented}
                >
                    <textarea
                        className="field h-auto min-h-24 py-2"
                        value={form.data.problem_presented}
                        maxLength={5000}
                        onChange={(event) =>
                            form.setData(
                                'problem_presented',
                                event.target.value,
                            )
                        }
                    />
                </FormField>
            </LookupFormDialog>
            <LookupConfirmDialog
                open={pending !== null}
                title={
                    pending?.is_active
                        ? `Deactivate ${pending.name}?`
                        : `Reactivate ${pending?.name ?? 'this assistance'}?`
                }
                description={
                    pending?.is_active
                        ? pending.in_use
                            ? 'Intakes use this assistance, so it will be marked inactive and kept.'
                            : 'Nothing uses this assistance, so it will be removed.'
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

AssistancesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Assistances',
            href: index(),
        },
    ],
};
