import { useCan } from '@/lib/can';

export function SoonTag() {
    return (
        <span className="text-[10px] font-medium tracking-wide text-zinc-400 uppercase">
            Soon
        </span>
    );
}

export function PrintSoonButton({
    label = 'Generate PDFs',
}: {
    label?: string;
}) {
    const can = useCan();

    if (!can('reports.print')) {
        return null;
    }

    return (
        <button
            type="button"
            disabled
            className="inline-flex h-8 cursor-not-allowed items-center gap-1.5 rounded-md border border-zinc-200 bg-zinc-50 px-2.5 text-[13px] text-zinc-400"
        >
            {label}
            <SoonTag />
        </button>
    );
}
