import { Check } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type WizardStep = {
    id: string;
    label: string;
    description: string;
};

export function Wizard({
    steps,
    current,
    onStep,
    children,
    sidebar,
    footer,
}: {
    steps: readonly WizardStep[];
    current: number;
    onStep: (index: number) => void;
    children: ReactNode;
    sidebar: ReactNode;
    footer: ReactNode;
}) {
    const step = steps[current] ?? steps[0];
    const onReview = current === steps.length - 1;
    const next = steps[current + 1];

    return (
        <>
            <div className="px-4 pt-3 lg:px-8">
                <nav aria-label="Intake steps" className="card mb-5 px-5 py-4">
                    <ol className="hidden items-center gap-3 md:grid md:grid-cols-3 md:gap-y-4 xl:flex xl:gap-0">
                        {steps.map((item, index) => {
                            const active = index === current;
                            const complete = onReview && index < current;
                            const last = index === steps.length - 1;

                            return (
                                <li
                                    key={item.id}
                                    className="flex flex-1 items-center"
                                    aria-current={active ? 'step' : undefined}
                                >
                                    <button
                                        type="button"
                                        className="flex items-center gap-2.5 rounded-lg text-left"
                                        onClick={() => onStep(index)}
                                    >
                                        {complete ? (
                                            <span className="grid size-7 shrink-0 place-items-center rounded-full border border-zinc-900 bg-white text-zinc-900">
                                                <Check
                                                    className="size-3.5"
                                                    aria-hidden
                                                />
                                            </span>
                                        ) : (
                                            <span
                                                className={cn(
                                                    'grid size-7 shrink-0 place-items-center rounded-full text-xs font-semibold',
                                                    active
                                                        ? 'bg-zinc-950 text-white ring-4 ring-zinc-950/10'
                                                        : 'border border-zinc-300 bg-white text-zinc-500',
                                                )}
                                            >
                                                {index + 1}
                                            </span>
                                        )}
                                        <span className="leading-tight">
                                            <span
                                                className={cn(
                                                    'block text-[13px] font-semibold whitespace-nowrap',
                                                    active || complete
                                                        ? 'text-zinc-950'
                                                        : 'text-zinc-500',
                                                )}
                                            >
                                                {item.label}
                                            </span>
                                            <span
                                                className={cn(
                                                    'mt-0.5 block text-[11.5px] whitespace-nowrap',
                                                    complete
                                                        ? 'text-emerald-700'
                                                        : 'text-zinc-400',
                                                )}
                                            >
                                                {complete
                                                    ? 'Complete'
                                                    : item.description}
                                            </span>
                                        </span>
                                    </button>
                                    {!last && (
                                        <span
                                            className={cn(
                                                'mx-3 hidden h-px flex-1 xl:block',
                                                onReview && index < current
                                                    ? 'bg-zinc-900'
                                                    : 'bg-zinc-200',
                                            )}
                                            aria-hidden
                                        />
                                    )}
                                </li>
                            );
                        })}
                    </ol>
                    <div className="md:hidden">
                        <div className="flex items-center justify-between text-[13px]">
                            <p className="font-semibold text-zinc-900">
                                Step {current + 1} of {steps.length} ·{' '}
                                {step.label}
                            </p>
                            <p className="text-zinc-500">
                                {onReview
                                    ? 'All steps complete'
                                    : `Next: ${next?.label ?? ''}`}
                            </p>
                        </div>
                        <div className="mt-2 h-1.5 overflow-hidden rounded-full bg-zinc-100">
                            <div
                                className="h-full rounded-full bg-zinc-900"
                                style={{
                                    width: `${((current + 1) / steps.length) * 100}%`,
                                }}
                            />
                        </div>
                    </div>
                </nav>
                <div className="grid items-start gap-5 pb-8 lg:grid-cols-[minmax(0,1fr)_320px]">
                    <div className="min-w-0 space-y-5">{children}</div>
                    {sidebar}
                </div>
            </div>
            <footer
                data-sticky-footer
                className="sticky bottom-0 z-20 border-t border-zinc-200 bg-white/95 backdrop-blur"
            >
                {footer}
            </footer>
        </>
    );
}

export function WizardSection({
    icon,
    title,
    description,
    children,
    action,
}: {
    icon: ReactNode;
    title: string;
    description?: string;
    children: ReactNode;
    action?: ReactNode;
}) {
    return (
        <section className="card">
            <div className="flex items-start gap-3 border-b border-zinc-100 px-5 py-4">
                <span className="grid size-8 shrink-0 place-items-center rounded-lg border border-zinc-200 text-zinc-600">
                    {icon}
                </span>
                <div className="min-w-0">
                    <h2 className="text-sm font-semibold text-zinc-900">
                        {title}
                    </h2>
                    {description && (
                        <p className="mt-0.5 text-xs text-zinc-500">
                            {description}
                        </p>
                    )}
                </div>
                {action && <div className="ml-auto">{action}</div>}
            </div>
            <div className="p-5">{children}</div>
        </section>
    );
}
