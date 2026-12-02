import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    Banknote,
    Calendar,
    ChevronDown,
    ChevronRight,
    ClipboardCheck,
    Coins,
    Download,
    FileUser,
    Plus,
} from 'lucide-react';
import { ApprovedAreaChart, IntakeDonut } from '@/components/dashboard-charts';
import { PageHeader } from '@/components/page-header';
import { SoonTag } from '@/components/print-soon';
import { StatCard } from '@/components/stat-card';
import { StatusBadge, type StatusName } from '@/components/status-badge';
import { useCan } from '@/lib/can';
import { formatPesoTrim } from '@/lib/money';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import {
    create,
    exportMethod,
    index as intakeIndex,
    show,
} from '@/routes/intakes';
import { index as municipalityIndex } from '@/routes/municipalities';

const RELOAD = [
    'filters',
    'period',
    'kpis',
    'approvedSeries',
    'series',
    'byType',
    'byMunicipality',
    'fundSources',
    'years',
    'weekBySource',
    'week',
] as const;

const RANGES = ['1d', '1w', '1m', '3m', '1y', 'all'] as const;

const TYPE_COLORS: Record<string, string> = {
    'Guarantee Letter': '#1F64E0',
    'Cash Advance': '#27272a',
    Cheque: '#d4d4d8',
};

const KPI_ICONS = {
    total_amount: Banknote,
    intakes: FileUser,
    average: Coins,
    awaiting: ClipboardCheck,
} as const;

const STATUSES: readonly StatusName[] = [
    'Draft',
    'For review',
    'Approved',
    'Released',
    'Returned',
];

type Direction = 'up' | 'down' | 'flat';

type Filters = {
    period: 'month' | 'year' | 'all';
    range: (typeof RANGES)[number];
    year: number;
};

type Kpi = {
    key: string;
    label: string;
    kind: 'money' | 'count';
    value: string;
    previous: string | null;
    direction: Direction;
    good: boolean;
    delta_ratio: number | null;
    comparison: string | null;
    waiting_over_three_days: number | null;
};

type SeriesPoint = {
    month: string;
    year: number;
    amount: string;
};

type TypeSlice = {
    key: string;
    name: string;
    count: number;
    amount: string;
    share: number;
};

type MunicipalityBar = {
    id: string | null;
    name: string;
    count: number;
    amount: string;
    share: number;
};

type FundItem = {
    id: string;
    name: string;
    code: string;
    amount: string;
    share: number;
};

type RecentIntake = {
    id: string;
    control_number: string | null;
    client_name: string;
    municipality: string | null;
    barangay: string | null;
    assistance: string | null;
    type: string | null;
    amount: string | null;
    status: string;
    encoded_at: string;
};

type PageProps = {
    greetingName: string;
    greeting: string;
    filters: Filters;
    period: {
        key: Filters['period'];
        label: string;
        phrase: string;
        options: { value: Filters['period']; label: string }[];
    };
    kpis: Kpi[];
    approvedSeries: SeriesPoint[];
    series: {
        range: Filters['range'];
        total: string;
        previous_total: string;
        direction: Direction;
        delta_ratio: number | null;
        comparison_label: string;
    };
    byType: TypeSlice[];
    byMunicipality: MunicipalityBar[];
    fundSources: {
        year: number;
        items: FundItem[];
        total: string;
        caption: string;
    };
    years: number[];
    weekBySource: { day: string; walk_in: number; referral: number }[];
    week: {
        referral_share: number;
        previous_share: number;
        direction: Direction;
        share_delta: number;
    };
    recentIntakes: RecentIntake[];
    awaitingReviewCount: number;
    canExport: boolean;
};

function asStatus(value: string): StatusName {
    return STATUSES.find((status) => status === value) ?? 'Draft';
}

function initials(name: string): string {
    const parts = name.split(' ').filter((part) => part !== '');
    const first = parts[0]?.[0] ?? '';
    const last = parts.length > 1 ? (parts[parts.length - 1]?.[0] ?? '') : '';

    return (first + last).toUpperCase() || '?';
}

function percent(ratio: number): string {
    return `${(Math.abs(ratio) * 100).toFixed(1)}%`;
}

function hintFor(kpi: Kpi): string {
    if (kpi.key === 'awaiting') {
        const waiting = kpi.waiting_over_three_days ?? 0;

        return waiting === 1
            ? '1 waiting over 3 days'
            : `${waiting} waiting over 3 days`;
    }

    if (kpi.previous === null || kpi.comparison === null) {
        return 'Approved and released';
    }

    const diff = Number(kpi.value) - Number(kpi.previous);
    const unchanged =
        kpi.kind === 'money' ? Math.abs(diff) < 0.005 : diff === 0;

    if (unchanged) {
        return `No change vs ${kpi.comparison}`;
    }

    const sign = diff > 0 ? '+' : '−';
    const amount =
        kpi.kind === 'money'
            ? formatPesoTrim(Math.abs(diff))
            : String(Math.abs(diff));

    return `${sign}${amount} vs ${kpi.comparison}`;
}

function trendFor(kpi: Kpi): { label: string; good: boolean } | null {
    if (kpi.delta_ratio === null || kpi.direction === 'flat') {
        return null;
    }

    return { label: percent(kpi.delta_ratio), good: kpi.good };
}

function Delta({
    direction,
    ratio,
    label,
}: {
    direction: Direction;
    ratio: number | null;
    label: string;
}) {
    if (direction === 'flat' || ratio === null) {
        return null;
    }

    const up = direction === 'up';

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 text-xs font-medium',
                up ? 'text-emerald-700' : 'text-red-700',
            )}
        >
            {up ? (
                <ArrowUp className="size-3.5" aria-hidden />
            ) : (
                <ArrowDown className="size-3.5" aria-hidden />
            )}
            {percent(ratio)} {label}
        </span>
    );
}

export default function Dashboard({
    greetingName,
    greeting,
    filters,
    period,
    kpis,
    approvedSeries,
    series,
    byType,
    byMunicipality,
    fundSources,
    years,
    weekBySource,
    week,
    recentIntakes,
    canExport,
}: PageProps) {
    const can = useCan();
    const showExport = canExport && can('intakes.export');
    const municipalities = byMunicipality.slice(0, 6);
    const maxMunicipality = Math.max(
        ...municipalities.map((row) => row.count),
        1,
    );
    const visibleFunds = fundSources.items.filter(
        (item) => Number(item.amount) > 0,
    );
    const typeTotal =
        kpis.find((kpi) => kpi.key === 'total_amount')?.value ?? '0.00';
    const typeCount = byType.reduce((sum, row) => sum + row.count, 0);
    const weekMax = Math.max(
        ...weekBySource.map((day) => day.walk_in + day.referral),
        1,
    );

    function visit(patch: Partial<Filters>): void {
        router.get(
            dashboard.url(),
            {
                period: patch.period ?? filters.period,
                range: patch.range ?? filters.range,
                year: patch.year ?? filters.year,
            },
            {
                preserveScroll: true,
                preserveState: true,
                only: [...RELOAD],
            },
        );
    }

    return (
        <>
            <Head title="Dashboard" />
            <PageHeader
                title="Dashboard"
                subtitle={`${greeting}, ${greetingName}. Here’s how assistance is moving across Davao del Sur ${period.phrase}.`}
                actions={
                    <div className="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                        <label className="relative min-w-0 flex-1 sm:flex-none">
                            <span className="sr-only">Date range</span>
                            <Calendar
                                className="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-zinc-500"
                                aria-hidden
                            />
                            <select
                                className="btn btn-outline w-full appearance-none !pr-8 !pl-8 sm:w-auto"
                                value={filters.period}
                                onChange={(event) =>
                                    visit({
                                        period: event.target
                                            .value as Filters['period'],
                                    })
                                }
                            >
                                {period.options.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                            <ChevronDown
                                className="pointer-events-none absolute top-1/2 right-2.5 size-3.5 -translate-y-1/2 text-zinc-400"
                                aria-hidden
                            />
                        </label>
                        {showExport && (
                            <a
                                href={exportMethod.url()}
                                className="btn btn-outline"
                                aria-label="Export intakes"
                                title="Exports hold personal data under the Data Privacy Act."
                            >
                                <Download className="size-4" aria-hidden />
                                <span className="hidden sm:inline">Export</span>
                            </a>
                        )}
                        {can('intakes.create') && (
                            <Link
                                href={create.url()}
                                className="btn btn-primary"
                            >
                                <Plus className="size-4" aria-hidden />
                                New intake
                            </Link>
                        )}
                    </div>
                }
            />
            <div className="space-y-4 px-4 pt-4 pb-10 lg:space-y-5 lg:px-8">
                <section
                    aria-label="Key figures"
                    className="grid grid-cols-2 gap-3 lg:gap-5 xl:grid-cols-4"
                >
                    {kpis.map((kpi) => {
                        const Icon =
                            KPI_ICONS[kpi.key as keyof typeof KPI_ICONS] ??
                            Banknote;

                        return (
                            <StatCard
                                key={kpi.key}
                                label={kpi.label}
                                value={
                                    kpi.kind === 'money'
                                        ? formatPesoTrim(kpi.value)
                                        : Number(kpi.value).toLocaleString(
                                              'en-PH',
                                          )
                                }
                                icon={Icon}
                                trend={trendFor(kpi)}
                                hint={hintFor(kpi)}
                            />
                        );
                    })}
                </section>

                <section className="grid gap-4 lg:gap-5 xl:grid-cols-3">
                    <div className="card p-4 sm:p-5 xl:col-span-2">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 className="text-sm font-semibold text-zinc-900">
                                    Assistance amount approved
                                </h2>
                                <div className="mt-2 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                    <p className="tnum text-[28px] font-semibold tracking-tight text-zinc-950">
                                        {formatPesoTrim(series.total)}
                                    </p>
                                    <Delta
                                        direction={series.direction}
                                        ratio={series.delta_ratio}
                                        label={`vs ${series.comparison_label}`}
                                    />
                                </div>
                            </div>
                            <div
                                className="flex flex-wrap items-center gap-1 rounded-lg bg-zinc-100 p-1"
                                role="group"
                                aria-label="Date range"
                            >
                                {RANGES.map((range) => (
                                    <button
                                        key={range}
                                        type="button"
                                        aria-pressed={filters.range === range}
                                        className={cn(
                                            'h-7 rounded-md px-2.5 text-xs font-medium',
                                            filters.range === range
                                                ? 'bg-white text-zinc-950 shadow-sm ring-1 ring-zinc-200'
                                                : 'text-zinc-500 hover:text-zinc-900',
                                        )}
                                        onClick={() => visit({ range })}
                                    >
                                        {range.toUpperCase()}
                                    </button>
                                ))}
                            </div>
                        </div>
                        <ApprovedAreaChart points={approvedSeries} />
                    </div>

                    <div className="card flex flex-col p-4 sm:p-5">
                        <div className="flex items-center justify-between gap-3">
                            <h2 className="text-sm font-semibold text-zinc-900">
                                By intake type
                            </h2>
                            <label className="relative">
                                <span className="sr-only">
                                    Intake type period
                                </span>
                                <select
                                    className="field !h-8 !w-auto appearance-none !pr-7 !pl-2 !text-xs !font-medium"
                                    value={filters.period}
                                    onChange={(event) =>
                                        visit({
                                            period: event.target
                                                .value as Filters['period'],
                                        })
                                    }
                                >
                                    <option value="month">This month</option>
                                    <option value="year">This year</option>
                                    <option value="all">All time</option>
                                </select>
                                <ChevronDown
                                    className="pointer-events-none absolute top-1/2 right-2 size-3.5 -translate-y-1/2 text-zinc-400"
                                    aria-hidden
                                />
                            </label>
                        </div>
                        <IntakeDonut
                            total={typeTotal}
                            count={typeCount}
                            slices={byType.map((row) => ({
                                name: row.name,
                                share: row.share,
                                color: TYPE_COLORS[row.name] ?? '#a1a1aa',
                            }))}
                        />
                        <ul className="mt-4 flex flex-wrap justify-center gap-x-4 gap-y-1 text-xs text-zinc-600">
                            {byType.map((row) => (
                                <li
                                    key={row.key}
                                    className="flex items-center gap-1.5"
                                >
                                    <span
                                        className="size-2.5 rounded-sm"
                                        style={{
                                            background:
                                                TYPE_COLORS[row.name] ??
                                                '#a1a1aa',
                                        }}
                                    />
                                    {row.name}
                                </li>
                            ))}
                        </ul>
                        <table className="mt-4 w-full text-[13px]">
                            <thead>
                                <tr className="text-left text-[11px] font-medium tracking-wide text-zinc-400 uppercase">
                                    <th className="pb-2 font-medium">Type</th>
                                    <th className="pb-2 text-right font-medium">
                                        Intakes
                                    </th>
                                    <th className="pb-2 text-right font-medium">
                                        Amount
                                    </th>
                                    <th className="pb-2 text-right font-medium">
                                        Share
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {byType.map((row) => (
                                    <tr
                                        key={row.key}
                                        className="border-t border-zinc-100"
                                    >
                                        <td className="py-2.5 pr-2 font-medium text-zinc-800">
                                            <span
                                                className="mr-2 inline-block size-2 rounded-full align-middle"
                                                style={{
                                                    background:
                                                        TYPE_COLORS[row.name] ??
                                                        '#a1a1aa',
                                                }}
                                            />
                                            {row.name}
                                        </td>
                                        <td className="tnum py-2.5 text-right text-zinc-600">
                                            {row.count.toLocaleString('en-PH')}
                                        </td>
                                        <td className="tnum py-2.5 text-right font-medium text-zinc-900">
                                            {formatPesoTrim(row.amount)}
                                        </td>
                                        <td className="tnum py-2.5 pl-2 text-right text-zinc-500">
                                            {Math.round(row.share * 100)}%
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {can('reports.view') && (
                            <button
                                type="button"
                                disabled
                                className="btn btn-outline mt-4 w-full"
                            >
                                View intake type report
                                <SoonTag />
                            </button>
                        )}
                    </div>
                </section>

                <section className="grid gap-4 md:grid-cols-2 lg:gap-5 xl:grid-cols-3">
                    <div className="card p-4 sm:p-5">
                        <h2 className="text-sm font-semibold text-zinc-900">
                            Intakes by municipality
                        </h2>
                        {municipalities.length === 0 ? (
                            <p className="mt-4 text-[13px] text-zinc-500">
                                No approved or released intakes in this period.
                            </p>
                        ) : (
                            <ul className="mt-4 space-y-4">
                                {municipalities.map((row) => (
                                    <li key={row.id ?? row.name}>
                                        <div className="flex items-baseline justify-between gap-3 text-[13px]">
                                            <span className="font-medium text-zinc-800">
                                                {row.name}
                                            </span>
                                            <span className="tnum text-zinc-500">
                                                <span className="font-semibold text-zinc-900">
                                                    {row.count.toLocaleString(
                                                        'en-PH',
                                                    )}
                                                </span>
                                                {' · '}
                                                {formatPesoTrim(row.amount)}
                                            </span>
                                        </div>
                                        <div
                                            className="mt-2 h-1.5 overflow-hidden rounded-full bg-zinc-100"
                                            role="progressbar"
                                            aria-label={`${row.name} share of intakes`}
                                            aria-valuenow={Math.round(
                                                row.share * 100,
                                            )}
                                            aria-valuemin={0}
                                            aria-valuemax={100}
                                        >
                                            <div
                                                className="h-full rounded-full bg-zinc-900"
                                                style={{
                                                    width: `${(row.count / maxMunicipality) * 100}%`,
                                                }}
                                            />
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {can('municipalities.view') &&
                            byMunicipality.length > 0 && (
                                <Link
                                    href={municipalityIndex.url()}
                                    className="mt-4 inline-flex items-center gap-1 text-xs font-medium text-zinc-600 hover:text-zinc-900"
                                >
                                    View all {byMunicipality.length}{' '}
                                    {byMunicipality.length === 1
                                        ? 'municipality'
                                        : 'municipalities'}
                                    <ChevronRight className="size-3.5" />
                                </Link>
                            )}
                    </div>

                    <div className="card p-4 sm:p-5">
                        <div className="flex items-center justify-between gap-3">
                            <h2 className="text-sm font-semibold text-zinc-900">
                                Fund sources
                            </h2>
                            <label className="relative">
                                <span className="sr-only">Year</span>
                                <select
                                    className="field !h-8 !w-[92px] appearance-none !px-2 !text-xs !font-medium"
                                    aria-label="Year"
                                    value={String(filters.year)}
                                    onChange={(event) =>
                                        visit({
                                            year: Number(event.target.value),
                                        })
                                    }
                                >
                                    {years.map((year) => (
                                        <option key={year} value={year}>
                                            {year}
                                        </option>
                                    ))}
                                </select>
                            </label>
                        </div>
                        <p className="mt-1 text-xs text-zinc-500">
                            {fundSources.caption}
                        </p>
                        {visibleFunds.length === 0 ? (
                            <p className="mt-4 text-[13px] text-zinc-500">
                                No approved or released intakes for this year.
                            </p>
                        ) : (
                            <ul className="mt-4 space-y-5">
                                {visibleFunds.map((item) => (
                                    <li key={item.id}>
                                        <div className="flex items-baseline justify-between gap-2 text-[13px]">
                                            <span className="truncate font-medium text-zinc-800">
                                                {item.name}
                                            </span>
                                            <span className="tnum shrink-0 text-zinc-500">
                                                <span className="font-semibold text-zinc-900">
                                                    {formatPesoTrim(
                                                        item.amount,
                                                    )}
                                                </span>
                                                {' · '}
                                                {Math.round(item.share * 100)}%
                                            </span>
                                        </div>
                                        <div
                                            className="mt-2 h-1.5 overflow-hidden rounded-full bg-zinc-100"
                                            role="progressbar"
                                            aria-label={`${item.name} share of the year’s total`}
                                            aria-valuenow={Math.round(
                                                item.share * 100,
                                            )}
                                            aria-valuemin={0}
                                            aria-valuemax={100}
                                        >
                                            <div
                                                className="h-full rounded-full bg-brand"
                                                style={{
                                                    width: `${Math.min(item.share * 100, 100)}%`,
                                                }}
                                            />
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <div className="mt-5 flex items-center justify-between border-t border-zinc-100 pt-4 text-[13px]">
                            <span className="text-zinc-500">
                                Total for {fundSources.year}
                            </span>
                            <span className="tnum font-semibold text-zinc-900">
                                {formatPesoTrim(fundSources.total)}
                            </span>
                        </div>
                    </div>

                    <div className="card p-4 sm:p-5 md:col-span-2 xl:col-span-1">
                        <h2 className="text-sm font-semibold text-zinc-900">
                            Intakes this week by source
                        </h2>
                        <ul className="mt-3 flex gap-4 text-xs text-zinc-600">
                            <li className="flex items-center gap-1.5">
                                <span className="size-2.5 rounded-sm bg-brand" />
                                Walk-in
                            </li>
                            <li className="flex items-center gap-1.5">
                                <span className="size-2.5 rounded-sm bg-zinc-800" />
                                Referral
                            </li>
                        </ul>
                        <div className="mt-5 flex items-end justify-between gap-2">
                            {weekBySource.map((day) => {
                                const total = day.walk_in + day.referral;

                                return (
                                    <div
                                        key={day.day}
                                        className="flex flex-1 flex-col items-center gap-2"
                                    >
                                        <div
                                            className="flex h-40 w-full max-w-[30px] flex-col justify-end overflow-hidden rounded-md"
                                            role="img"
                                            aria-label={`${day.day}: ${day.walk_in} walk-in, ${day.referral} referral`}
                                        >
                                            <div
                                                className="w-full bg-zinc-800"
                                                style={{
                                                    height: `${(day.referral / weekMax) * 100}%`,
                                                }}
                                            />
                                            <div
                                                className="w-full bg-brand"
                                                style={{
                                                    height: `${(day.walk_in / weekMax) * 100}%`,
                                                }}
                                            />
                                        </div>
                                        <span className="text-[11px] text-zinc-500">
                                            {day.day}
                                        </span>
                                        <span className="sr-only">
                                            {total} intakes
                                        </span>
                                    </div>
                                );
                            })}
                        </div>
                        <div className="mt-5 flex items-center justify-between border-t border-zinc-100 pt-4 text-[13px]">
                            <span className="text-zinc-500">
                                Referral share
                            </span>
                            <span className="tnum flex items-center gap-2 font-semibold text-zinc-900">
                                {percent(week.referral_share)}
                                <Delta
                                    direction={week.direction}
                                    ratio={week.share_delta}
                                    label=""
                                />
                            </span>
                        </div>
                    </div>
                </section>

                <section className="card overflow-hidden">
                    <div className="flex items-center justify-between gap-3 px-5 py-4">
                        <div>
                            <h2 className="text-sm font-semibold text-zinc-900">
                                Recent intakes
                            </h2>
                            <p className="mt-0.5 text-xs text-zinc-500">
                                Latest records encoded by your office
                            </p>
                        </div>
                        {can('intakes.view') && (
                            <Link
                                href={intakeIndex.url()}
                                className="btn btn-outline btn-sm"
                            >
                                View all
                                <ChevronRight className="size-3.5" />
                            </Link>
                        )}
                    </div>
                    {recentIntakes.length === 0 ? (
                        <p className="border-t border-zinc-100 px-5 py-8 text-center text-[13px] text-zinc-500">
                            No intakes yet.
                        </p>
                    ) : (
                        <>
                            <div className="hidden overflow-x-auto md:block">
                                <table className="w-full text-[13px]">
                                    <thead className="bg-zinc-50/80 text-left text-[11px] tracking-wide text-zinc-500 uppercase">
                                        <tr>
                                            <th className="py-2.5 pr-3 pl-5 font-medium">
                                                Control no.
                                            </th>
                                            <th className="px-3 py-2.5 font-medium">
                                                Client
                                            </th>
                                            <th className="px-3 py-2.5 font-medium">
                                                Municipality
                                            </th>
                                            <th className="px-3 py-2.5 font-medium">
                                                Assistance
                                            </th>
                                            <th className="px-3 py-2.5 font-medium">
                                                Type
                                            </th>
                                            <th className="px-3 py-2.5 text-right font-medium">
                                                Amount
                                            </th>
                                            <th className="px-3 py-2.5 font-medium">
                                                Status
                                            </th>
                                            <th className="py-2.5 pr-5 pl-3 text-right font-medium">
                                                Encoded
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {recentIntakes.map((row) => (
                                            <tr
                                                key={row.id}
                                                className="border-t border-zinc-100 hover:bg-zinc-50/70"
                                            >
                                                <td className="tnum py-3 pr-3 pl-5 text-[12.5px] font-medium text-zinc-500">
                                                    {row.control_number ?? '—'}
                                                </td>
                                                <td className="px-3 py-3">
                                                    <div className="flex items-center gap-2.5">
                                                        <span className="grid size-7 place-items-center rounded-full bg-zinc-100 text-[10.5px] font-semibold text-zinc-600">
                                                            {initials(
                                                                row.client_name,
                                                            )}
                                                        </span>
                                                        {can('intakes.view') ? (
                                                            <Link
                                                                href={show.url(
                                                                    row.id,
                                                                )}
                                                                className="font-medium text-zinc-900 hover:underline"
                                                            >
                                                                {
                                                                    row.client_name
                                                                }
                                                            </Link>
                                                        ) : (
                                                            <span className="font-medium text-zinc-900">
                                                                {
                                                                    row.client_name
                                                                }
                                                            </span>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-3 py-3 text-zinc-600">
                                                    {row.municipality ?? '—'}
                                                    {row.barangay && (
                                                        <span className="text-zinc-400">
                                                            {' '}
                                                            · {row.barangay}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3 text-zinc-600">
                                                    {row.assistance ?? '—'}
                                                </td>
                                                <td className="px-3 py-3">
                                                    {row.type ? (
                                                        <span className="inline-flex items-center rounded-md border border-zinc-200 bg-white px-1.5 py-0.5 text-[11.5px] font-medium text-zinc-700">
                                                            {row.type}
                                                        </span>
                                                    ) : (
                                                        '—'
                                                    )}
                                                </td>
                                                <td className="tnum px-3 py-3 text-right font-medium text-zinc-900">
                                                    {row.amount
                                                        ? formatPesoTrim(
                                                              row.amount,
                                                          )
                                                        : '—'}
                                                </td>
                                                <td className="px-3 py-3">
                                                    <StatusBadge
                                                        status={asStatus(
                                                            row.status,
                                                        )}
                                                    />
                                                </td>
                                                <td className="tnum py-3 pr-5 pl-3 text-right text-zinc-500">
                                                    {row.encoded_at}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            <ul className="md:hidden">
                                {recentIntakes.map((row) => (
                                    <li
                                        key={row.id}
                                        className="flex items-start gap-3 border-t border-zinc-100 px-4 py-3.5"
                                    >
                                        <span className="grid size-8 place-items-center rounded-full bg-zinc-100 text-[11px] font-semibold text-zinc-600">
                                            {initials(row.client_name)}
                                        </span>
                                        <div className="min-w-0 flex-1">
                                            <div className="flex items-center justify-between gap-2">
                                                {can('intakes.view') ? (
                                                    <Link
                                                        href={show.url(row.id)}
                                                        className="truncate text-[13px] font-medium text-zinc-900"
                                                    >
                                                        {row.client_name}
                                                    </Link>
                                                ) : (
                                                    <p className="truncate text-[13px] font-medium text-zinc-900">
                                                        {row.client_name}
                                                    </p>
                                                )}
                                                <p className="tnum text-[13px] font-semibold text-zinc-900">
                                                    {row.amount
                                                        ? formatPesoTrim(
                                                              row.amount,
                                                          )
                                                        : '—'}
                                                </p>
                                            </div>
                                            <div className="mt-1 flex items-center justify-between gap-2">
                                                <p className="truncate text-xs text-zinc-500">
                                                    {[
                                                        row.assistance,
                                                        row.municipality,
                                                    ]
                                                        .filter(
                                                            (part) =>
                                                                part !== null &&
                                                                part !== '',
                                                        )
                                                        .join(' · ') || '—'}
                                                </p>
                                                <StatusBadge
                                                    status={asStatus(
                                                        row.status,
                                                    )}
                                                />
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}
                </section>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
