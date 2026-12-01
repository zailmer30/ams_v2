import { usePage } from '@inertiajs/react';

export function FlashStatus({ className }: { className?: string }) {
    const { flash } = usePage().props;

    if (!flash.success && !flash.error) {
        return null;
    }

    return (
        <div className={className ?? 'mb-4 space-y-2'}>
            {flash.success && (
                <p
                    role="status"
                    className="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-[13px] text-zinc-700"
                >
                    {flash.success}
                </p>
            )}
            {flash.error && (
                <p
                    role="alert"
                    className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[13px] font-medium text-red-700"
                >
                    {flash.error}
                </p>
            )}
        </div>
    );
}
