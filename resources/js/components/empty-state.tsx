import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function EmptyState({
    icon: Icon,
    title,
    description,
    actions,
    tone = 'neutral',
    reference,
    detail,
    className,
}: {
    icon?: LucideIcon;
    title: string;
    description?: string;
    actions?: ReactNode;
    tone?: 'neutral' | 'danger';
    reference?: string;
    detail?: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'flex flex-col items-center px-6 py-10 text-center',
                className,
            )}
        >
            {Icon && (
                <div
                    className={cn(
                        'mb-3 flex size-11 items-center justify-center rounded-full',
                        tone === 'danger'
                            ? 'bg-red-50 text-red-600'
                            : 'bg-zinc-100 text-zinc-600',
                    )}
                >
                    <Icon className="size-5" aria-hidden />
                </div>
            )}
            <h2 className="text-sm font-semibold text-zinc-950">{title}</h2>
            {description && (
                <p className="mt-1 max-w-[260px] text-[13px] text-zinc-500">
                    {description}
                </p>
            )}
            {detail}
            {reference && (
                <p className="mt-2 font-mono text-[11px] text-zinc-500">
                    Error ref. {reference}
                </p>
            )}
            {actions && (
                <div className="mt-4 flex flex-wrap items-center justify-center gap-2">
                    {actions}
                </div>
            )}
        </div>
    );
}
