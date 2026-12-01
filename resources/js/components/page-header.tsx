import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import type { ReactNode } from 'react';
import type { BreadcrumbItem } from '@/types';

export function PageHeader({
    title,
    subtitle,
    crumbs = [],
    actions,
}: {
    title: string;
    subtitle?: string;
    crumbs?: BreadcrumbItem[];
    actions?: ReactNode;
}) {
    return (
        <header className="px-4 pt-6 lg:px-8 lg:pt-7">
            {crumbs.length > 0 && (
                <nav aria-label="Breadcrumb" className="mb-2">
                    <ol className="flex flex-wrap items-center gap-1 text-xs text-zinc-500">
                        {crumbs.map((crumb, index) => {
                            const last = index === crumbs.length - 1;

                            return (
                                <li
                                    key={`${crumb.title}-${index}`}
                                    className="flex items-center gap-1"
                                >
                                    {index > 0 && (
                                        <ChevronRight
                                            className="size-3 text-zinc-300"
                                            aria-hidden
                                        />
                                    )}
                                    {last ? (
                                        <span
                                            className="font-medium text-zinc-900"
                                            aria-current="page"
                                        >
                                            {crumb.title}
                                        </span>
                                    ) : (
                                        <Link
                                            href={crumb.href}
                                            className="rounded-sm hover:text-zinc-800"
                                        >
                                            {crumb.title}
                                        </Link>
                                    )}
                                </li>
                            );
                        })}
                    </ol>
                </nav>
            )}
            <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 className="text-[22px] font-semibold tracking-tight text-zinc-950 lg:text-2xl">
                        {title}
                    </h1>
                    {subtitle && (
                        <p className="mt-1 text-[13px] text-zinc-500">
                            {subtitle}
                        </p>
                    )}
                </div>
                {actions && (
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
                        {actions}
                    </div>
                )}
            </div>
        </header>
    );
}
