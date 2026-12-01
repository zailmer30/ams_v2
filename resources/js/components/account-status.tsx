import { cn } from '@/lib/utils';

export function AccountStatus({
    active,
    className,
}: {
    active: boolean;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11.5px] font-medium ring-1 ring-inset',
                active
                    ? 'bg-emerald-50 text-emerald-800 ring-emerald-200'
                    : 'bg-zinc-100 text-zinc-700 ring-zinc-200',
                className,
            )}
        >
            <span
                className={cn(
                    'size-1.5 rounded-full',
                    active ? 'bg-emerald-500' : 'bg-zinc-400',
                )}
                aria-hidden
            />
            {active ? 'Active' : 'Deactivated'}
        </span>
    );
}
