import { Link, usePage } from '@inertiajs/react';
import {
    Banknote,
    BarChart3,
    ClipboardList,
    Coins,
    FileUser,
    Handshake,
    Landmark,
    LayoutDashboard,
    LifeBuoy,
    Monitor,
    MoreHorizontal,
    ScrollText,
    Settings,
    Shield,
    Ticket,
    Users,
    type LucideIcon,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { UserMenuContent } from '@/components/user-menu-content';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useInitials } from '@/hooks/use-initials';
import { useCan } from '@/lib/can';
import {
    navigation,
    visibleNavigation,
    type NavIconName,
} from '@/lib/navigation';
import { cn } from '@/lib/utils';

const icons: Record<NavIconName, LucideIcon> = {
    dashboard: LayoutDashboard,
    intakes: FileUser,
    reports: BarChart3,
    assistances: Handshake,
    payees: Coins,
    'fund-sources': Banknote,
    municipalities: Landmark,
    counter: Ticket,
    'queue-display': Monitor,
    services: ClipboardList,
    users: Users,
    roles: Shield,
    audit: ScrollText,
    settings: Settings,
};

export function Wordmark({
    href,
    compact = false,
}: {
    href: string;
    compact?: boolean;
}) {
    return (
        <Link
            href={href}
            className="flex min-w-0 items-center gap-2.5 rounded-lg"
            aria-label="AMS, Assistance Management"
        >
            <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-950 text-sm font-semibold text-white">
                A
            </span>
            <span
                className={cn('min-w-0', compact && 'sr-only sm:not-sr-only')}
            >
                <span className="flex items-center gap-1.5">
                    <span className="text-sm font-semibold text-zinc-950">
                        AMS
                    </span>
                    <span className="rounded border border-zinc-200 px-1 text-[10px] leading-4 font-medium text-zinc-500">
                        v2
                    </span>
                </span>
                <span className="block truncate text-[11px] text-zinc-500">
                    Assistance Management
                </span>
            </span>
        </Link>
    );
}

export function AppSidebar({
    onNavigate,
    awaitingReviewCount = null,
    closeButton = null,
}: {
    onNavigate?: () => void;
    awaitingReviewCount?: number | null;
    closeButton?: ReactNode;
}) {
    const canAccess = useCan();
    const { auth } = usePage().props;
    const { currentUrl, isCurrentUrl } = useCurrentUrl();
    const initials = useInitials();
    const groups = visibleNavigation(navigation, canAccess);
    const home = canAccess('dashboard.view') ? '/dashboard' : '/help';
    const user = auth.user;
    const roleLine = auth.roles.length > 0 ? auth.roles.join(', ') : 'Account';

    const isActive = (href: string) => {
        if (href === '/dashboard' || href === '/help') {
            return isCurrentUrl(href);
        }

        return currentUrl === href || currentUrl.startsWith(`${href}/`);
    };

    return (
        <div className="flex h-full min-h-0 flex-col">
            <div className="flex items-start justify-between gap-2 px-3 pt-4 pb-2">
                <Wordmark href={home} />
                {closeButton}
            </div>
            <nav
                aria-label="Main"
                className="flex-1 space-y-4 overflow-y-auto px-3 pb-4"
            >
                {groups.map((group) => (
                    <div key={group.label}>
                        <p className="px-2.5 pt-2 pb-1 text-[11px] font-medium tracking-[.08em] text-zinc-500 uppercase">
                            {group.label}
                        </p>
                        <ul className="space-y-0.5">
                            {group.items.map((item) => {
                                const Icon = icons[item.icon];
                                const active =
                                    item.available && isActive(item.href);
                                const badge =
                                    item.badge === 'awaiting-review' &&
                                    awaitingReviewCount !== null &&
                                    awaitingReviewCount > 0
                                        ? awaitingReviewCount
                                        : null;

                                const row = (
                                    <>
                                        <Icon
                                            className={cn(
                                                'nav-ic size-4 shrink-0',
                                                active
                                                    ? 'text-brand'
                                                    : 'text-zinc-500',
                                                !item.available &&
                                                    'text-zinc-400',
                                            )}
                                            strokeWidth={1.75}
                                            aria-hidden
                                        />
                                        <span className="truncate">
                                            {item.title}
                                        </span>
                                        {(badge !== null ||
                                            !item.available) && (
                                            <span className="ml-auto flex items-center gap-1.5">
                                                {badge !== null && (
                                                    <span className="rounded-full bg-zinc-100 px-1.5 text-[11px] font-medium text-zinc-600 tabular-nums">
                                                        {badge}
                                                    </span>
                                                )}
                                                {!item.available && (
                                                    <span className="text-[10px] font-medium tracking-wide text-zinc-500 uppercase">
                                                        Soon
                                                    </span>
                                                )}
                                            </span>
                                        )}
                                    </>
                                );

                                if (!item.available) {
                                    return (
                                        <li key={item.title}>
                                            <Tooltip>
                                                <TooltipTrigger asChild>
                                                    <span className="block">
                                                        <button
                                                            type="button"
                                                            disabled
                                                            aria-disabled="true"
                                                            className="flex h-9 w-full cursor-not-allowed items-center gap-2.5 rounded-lg px-2.5 text-left text-[13px] text-zinc-400 disabled:opacity-100"
                                                        >
                                                            {row}
                                                        </button>
                                                    </span>
                                                </TooltipTrigger>
                                                <TooltipContent>
                                                    Coming soon
                                                </TooltipContent>
                                            </Tooltip>
                                        </li>
                                    );
                                }

                                return (
                                    <li key={item.title}>
                                        <Link
                                            href={item.href}
                                            aria-current={
                                                active ? 'page' : undefined
                                            }
                                            prefetch
                                            onClick={() => onNavigate?.()}
                                            className={cn(
                                                'nav-link flex h-9 items-center gap-2.5 rounded-lg px-2.5 text-[13px] text-zinc-600 hover:bg-zinc-50',
                                                active &&
                                                    'bg-zinc-100 font-semibold text-zinc-950',
                                            )}
                                        >
                                            {row}
                                        </Link>
                                    </li>
                                );
                            })}
                        </ul>
                    </div>
                ))}
            </nav>
            <div className="space-y-2 border-t border-zinc-100 px-3 py-3">
                <Link
                    href="/help"
                    onClick={onNavigate}
                    className="flex h-9 items-center gap-2.5 rounded-lg px-2.5 text-[13px] text-zinc-600 hover:bg-zinc-50"
                    aria-current={isCurrentUrl('/help') ? 'page' : undefined}
                >
                    <LifeBuoy
                        className="size-4 text-zinc-500"
                        strokeWidth={1.75}
                        aria-hidden
                    />
                    Help center
                </Link>
                {user && (
                    <div className="flex items-center gap-2 rounded-xl border border-zinc-200 p-2">
                        <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-[11px] font-medium text-white">
                            {initials(user.name)}
                        </span>
                        <span className="min-w-0 flex-1">
                            <span className="block truncate text-[13px] font-medium text-zinc-950">
                                {user.name}
                            </span>
                            <span className="block truncate text-[11px] text-zinc-500">
                                {roleLine}
                            </span>
                        </span>
                        <DropdownMenu>
                            <DropdownMenuTrigger
                                className="inline-flex size-8 items-center justify-center rounded-md text-zinc-500 hover:bg-zinc-50"
                                aria-label={`Account menu for ${user.name}`}
                            >
                                <MoreHorizontal className="size-4" />
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-56">
                                <UserMenuContent user={user} />
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                )}
            </div>
        </div>
    );
}
