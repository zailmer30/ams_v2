import { cn } from '@/lib/utils';

const tones = {
    Draft: {
        bg: 'bg-zinc-100',
        text: 'text-zinc-700',
        ring: 'ring-zinc-200',
        dot: 'bg-zinc-400',
    },
    Waiting: {
        bg: 'bg-zinc-100',
        text: 'text-zinc-700',
        ring: 'ring-zinc-200',
        dot: 'bg-zinc-400',
    },
    'For review': {
        bg: 'bg-amber-50',
        text: 'text-amber-800',
        ring: 'ring-amber-200',
        dot: 'bg-amber-500',
    },
    Called: {
        bg: 'bg-amber-50',
        text: 'text-amber-800',
        ring: 'ring-amber-200',
        dot: 'bg-amber-500',
    },
    Approved: {
        bg: 'bg-sky-50',
        text: 'text-sky-800',
        ring: 'ring-sky-200',
        dot: 'bg-sky-500',
    },
    Serving: {
        bg: 'bg-sky-50',
        text: 'text-sky-800',
        ring: 'ring-sky-200',
        dot: 'bg-sky-500',
    },
    Released: {
        bg: 'bg-emerald-50',
        text: 'text-emerald-800',
        ring: 'ring-emerald-200',
        dot: 'bg-emerald-500',
    },
    Done: {
        bg: 'bg-emerald-50',
        text: 'text-emerald-800',
        ring: 'ring-emerald-200',
        dot: 'bg-emerald-500',
    },
    Returned: {
        bg: 'bg-red-50',
        text: 'text-red-700',
        ring: 'ring-red-200',
        dot: 'bg-red-500',
    },
    Skipped: {
        bg: 'bg-red-50',
        text: 'text-red-700',
        ring: 'ring-red-200',
        dot: 'bg-red-500',
    },
    Transferred: {
        bg: 'bg-violet-50',
        text: 'text-violet-800',
        ring: 'ring-violet-200',
        dot: 'bg-violet-500',
    },
} as const;

export type StatusName = keyof typeof tones;

export function StatusBadge({
    status,
    className,
}: {
    status: StatusName;
    className?: string;
}) {
    const tone = tones[status];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11.5px] font-medium ring-1 ring-inset',
                tone.bg,
                tone.text,
                tone.ring,
                className,
            )}
        >
            <span
                className={cn('size-1.5 rounded-full', tone.dot)}
                aria-hidden
            />
            {status}
        </span>
    );
}

export const StatusPill = StatusBadge;
