import { router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { clearedTableQuery, type TableQuery } from '@/lib/table-query';

export type IntakeFilterValues = {
    search: string;
    status: string;
    type: string;
    municipality_id: string;
    fund_source_id: string;
    date_from: string;
    date_to: string;
    per_page: number;
    sort: string;
    direction: string;
    assistance_id?: string;
};

export type AssistanceFilterOption = {
    id: string;
    name: string;
};

export type IntakeFilterOptions = {
    types: { value: string; label: string }[];
    municipalities: { id: string; name: string }[];
    fund_sources: { id: string; title: string }[];
};

export function useListLoadError(): [boolean, () => void] {
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        const stopHttp = router.on('httpException', (event) => {
            if (event.detail.response.status >= 500) {
                setFailed(true);
            }
        });
        const stopNetwork = router.on('networkError', () => setFailed(true));
        const stopSuccess = router.on('success', () => setFailed(false));

        return () => {
            stopHttp();
            stopNetwork();
            stopSuccess();
        };
    }, []);

    return [failed, () => setFailed(false)];
}

export function IntakeFilters({
    filters,
    options,
    filtering,
    visit,
    assistances,
}: {
    filters: IntakeFilterValues;
    options: IntakeFilterOptions;
    filtering: boolean;
    visit: (patch: TableQuery) => void;
    assistances?: AssistanceFilterOption[];
}) {
    return (
        <>
            <span className="inline-flex h-9 items-center gap-1.5 rounded-full border border-zinc-200 bg-white px-3 text-[13px] text-zinc-600">
                <span className="text-zinc-500">Date</span>
                <input
                    type="date"
                    className="h-8 bg-transparent text-[13px] text-zinc-900 outline-none"
                    value={filters.date_from}
                    aria-label="Encoded from"
                    onChange={(event) =>
                        visit({ date_from: event.target.value })
                    }
                />
                <span aria-hidden className="text-zinc-300">
                    –
                </span>
                <input
                    type="date"
                    className="h-8 bg-transparent text-[13px] text-zinc-900 outline-none"
                    value={filters.date_to}
                    aria-label="Encoded to"
                    onChange={(event) => visit({ date_to: event.target.value })}
                />
                {(filters.date_from !== '' || filters.date_to !== '') && (
                    <ClearChip
                        label="date"
                        onClick={() => visit({ date_from: '', date_to: '' })}
                    />
                )}
            </span>
            <ChipSelect
                label="Type"
                value={filters.type}
                onChange={(type) => visit({ type })}
                onClear={() => visit({ type: '' })}
            >
                <option value="">Any</option>
                {options.types.map((type) => (
                    <option key={type.value} value={type.value}>
                        {type.label}
                    </option>
                ))}
            </ChipSelect>
            {assistances !== undefined && (
                <ChipSelect
                    label="Assistance"
                    value={filters.assistance_id ?? ''}
                    onChange={(assistance_id) => visit({ assistance_id })}
                    onClear={() => visit({ assistance_id: '' })}
                >
                    <option value="">Any</option>
                    {assistances.map((assistance) => (
                        <option key={assistance.id} value={assistance.id}>
                            {assistance.name}
                        </option>
                    ))}
                </ChipSelect>
            )}
            <ChipSelect
                label="Municipality"
                value={filters.municipality_id}
                onChange={(municipality_id) => visit({ municipality_id })}
                onClear={() => visit({ municipality_id: '' })}
            >
                <option value="">Any</option>
                {options.municipalities.map((municipality) => (
                    <option key={municipality.id} value={municipality.id}>
                        {municipality.name}
                    </option>
                ))}
            </ChipSelect>
            <ChipSelect
                label="Fund source"
                value={filters.fund_source_id}
                onChange={(fund_source_id) => visit({ fund_source_id })}
                onClear={() => visit({ fund_source_id: '' })}
            >
                <option value="">Any</option>
                {options.fund_sources.map((fund) => (
                    <option key={fund.id} value={fund.id}>
                        {fund.title}
                    </option>
                ))}
            </ChipSelect>
            {filtering && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => visit(clearedTableQuery(filters))}
                >
                    Clear all
                </Button>
            )}
        </>
    );
}

function ChipSelect({
    label,
    value,
    onChange,
    onClear,
    children,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
    onClear: () => void;
    children: ReactNode;
}) {
    return (
        <span className="inline-flex h-9 items-center gap-1 rounded-full border border-zinc-200 bg-white pr-1 pl-3 text-[13px] text-zinc-600">
            <span className="text-zinc-500">{label}</span>
            <select
                className="h-8 max-w-40 bg-transparent pr-1 text-[13px] text-zinc-900 outline-none"
                value={value}
                aria-label={`Filter by ${label}`}
                onChange={(event) => onChange(event.target.value)}
            >
                {children}
            </select>
            {value !== '' && <ClearChip label={label} onClick={onClear} />}
        </span>
    );
}

function ClearChip({ label, onClick }: { label: string; onClick: () => void }) {
    return (
        <button
            type="button"
            className="rounded-full p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700"
            aria-label={`Remove ${label} filter`}
            onClick={onClick}
        >
            <X className="size-3" aria-hidden />
        </button>
    );
}
