import { ArrowDown, ArrowUp, type LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';

export function StatCard({
    label,
    value,
    icon: Icon,
    trend = null,
    hint = null,
}: {
    label: string;
    value: string;
    icon: LucideIcon;
    trend?: { label: string; good: boolean } | null;
    hint?: string | null;
}) {
    return (
        <div className="card min-w-0 p-4 sm:p-5">
            <div className="flex items-center gap-2">
                <span className="grid size-7 shrink-0 place-items-center rounded-lg border border-zinc-200 text-zinc-500">
                    <Icon className="size-3.5" aria-hidden />
                </span>
                <p className="text-[13px] leading-tight font-medium text-zinc-500">
                    {label}
                </p>
            </div>
            <p className="tnum mt-3 text-xl font-semibold tracking-tight text-zinc-950 sm:text-[26px]">
                {value}
            </p>
            {(trend || hint) && (
                <div className="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1">
                    {trend && (
                        <span
                            className={cn(
                                'tnum inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[11px] font-semibold',
                                trend.good
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : 'bg-red-50 text-red-700',
                            )}
                        >
                            {trend.good ? (
                                <ArrowUp className="size-3" aria-hidden />
                            ) : (
                                <ArrowDown className="size-3" aria-hidden />
                            )}
                            {trend.label}
                        </span>
                    )}
                    {hint && (
                        <span className="text-xs text-zinc-500">{hint}</span>
                    )}
                </div>
            )}
        </div>
    );
}
