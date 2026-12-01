import { usePage } from '@inertiajs/react';
import { Bell, Menu, Search, X } from 'lucide-react';
import { useEffect, useId, useRef, useState, type ReactNode } from 'react';
import { AppSidebar, Wordmark } from '@/components/app-sidebar';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { UserMenuContent } from '@/components/user-menu-content';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useInitials } from '@/hooks/use-initials';
import { useCan } from '@/lib/can';
import type { BreadcrumbItem } from '@/types';

export function AppShell({
    children,
    variant = 'sidebar',
    breadcrumbs = [],
}: {
    children: ReactNode;
    variant?: 'header' | 'sidebar';
    breadcrumbs?: BreadcrumbItem[];
}) {
    if (variant === 'header') {
        return (
            <div className="flex min-h-screen w-full flex-col">{children}</div>
        );
    }

    return <StaffShell breadcrumbs={breadcrumbs}>{children}</StaffShell>;
}

function StaffShell({
    children,
    breadcrumbs,
}: {
    children: ReactNode;
    breadcrumbs: BreadcrumbItem[];
}) {
    const page = usePage();
    const canAccess = useCan();
    const initials = useInitials();
    const searchId = useId();
    const desktopSearchRef = useRef<HTMLInputElement>(null);
    const drawerRef = useRef<HTMLElement>(null);
    const closeRef = useRef<HTMLButtonElement>(null);
    const [isDesktop, setIsDesktop] = useState(() =>
        typeof window === 'undefined'
            ? true
            : window.matchMedia('(min-width: 1024px)').matches,
    );
    const [open, setOpen] = useState(() => page.url.includes('drawer=open'));
    const [searchOpen, setSearchOpen] = useState(false);
    const [syncedAt] = useState(() =>
        new Date().toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
        }),
    );
    const user = page.props.auth.user;
    const rawCount = page.props.awaitingReviewCount;
    const awaitingReviewCount = typeof rawCount === 'number' ? rawCount : null;
    const home = canAccess('dashboard.view') ? '/dashboard' : '/help';

    useEffect(() => {
        const media = window.matchMedia('(min-width: 1024px)');
        const update = () => setIsDesktop(media.matches);
        update();
        media.addEventListener('change', update);

        return () => media.removeEventListener('change', update);
    }, []);

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (
                (event.ctrlKey || event.metaKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();

                if (window.matchMedia('(min-width: 1024px)').matches) {
                    desktopSearchRef.current?.focus();
                } else {
                    setSearchOpen(true);
                }
            }

            if (event.key === 'Escape' && open && !isDesktop) {
                setOpen(false);
            }
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, [isDesktop, open]);

    useEffect(() => {
        if (!open || isDesktop) {
            return;
        }

        const node = drawerRef.current;
        const previouslyFocused = document.activeElement;
        closeRef.current?.focus();
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key !== 'Tab' || !node) {
                return;
            }

            const focusable = node.querySelectorAll<HTMLElement>(
                'a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])',
            );

            if (focusable.length === 0) {
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        };

        node?.addEventListener('keydown', onKeyDown);

        return () => {
            node?.removeEventListener('keydown', onKeyDown);
            document.body.style.overflow = previousOverflow;

            if (previouslyFocused instanceof HTMLElement) {
                previouslyFocused.focus();
            }
        };
    }, [isDesktop, open]);

    return (
        <div className="staff-shell min-h-screen">
            <a
                href="#main"
                className="sr-only z-[60] rounded-md bg-white px-3 py-2 text-sm font-medium text-zinc-950 focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
            >
                Skip to content
            </a>
            {open && !isDesktop && (
                <div
                    className="fixed inset-0 z-40 bg-zinc-950/30 lg:hidden"
                    aria-hidden
                    onClick={() => setOpen(false)}
                />
            )}
            <aside
                ref={drawerRef}
                id="app-navigation"
                className={[
                    'staff-drawer fixed inset-y-0 left-0 z-50 flex w-[min(304px,calc(100vw-3.5rem))] flex-col border-r border-zinc-200 bg-white transition-transform duration-200 lg:w-60 lg:translate-x-0',
                    open ? 'translate-x-0' : '-translate-x-full',
                ].join(' ')}
                inert={!isDesktop && !open ? true : undefined}
                aria-hidden={!isDesktop && !open ? true : undefined}
            >
                <AppSidebar
                    onNavigate={() => setOpen(false)}
                    awaitingReviewCount={awaitingReviewCount}
                    closeButton={
                        <button
                            ref={closeRef}
                            type="button"
                            className="inline-flex size-9 items-center justify-center rounded-md text-zinc-700 hover:bg-zinc-50 lg:hidden"
                            onClick={() => setOpen(false)}
                            aria-label="Close navigation"
                        >
                            <X className="size-5" />
                        </button>
                    }
                />
            </aside>
            <div
                className="min-w-0 lg:pl-60"
                inert={!isDesktop && open ? true : undefined}
            >
                <header className="sticky top-0 z-30 flex h-14 items-center gap-2 border-b border-zinc-200 bg-white px-3 lg:hidden">
                    <button
                        type="button"
                        className="inline-flex size-9 items-center justify-center rounded-md text-zinc-800"
                        aria-label="Open navigation"
                        aria-expanded={open}
                        aria-controls="app-navigation"
                        onClick={() => setOpen(true)}
                    >
                        <Menu className="size-5" />
                    </button>
                    <Wordmark href={home} />
                    <div className="ml-auto flex items-center gap-1">
                        <button
                            type="button"
                            className="inline-flex size-9 items-center justify-center rounded-md text-zinc-700"
                            aria-label="Search"
                            onClick={() => setSearchOpen(true)}
                        >
                            <Search className="size-4" />
                        </button>
                        <NotificationsButton />
                        {user && (
                            <AccountButton
                                name={user.name}
                                initials={initials(user.name)}
                            />
                        )}
                    </div>
                </header>
                <header className="hidden h-16 items-center gap-4 border-b border-zinc-200 bg-white px-8 lg:flex">
                    <label
                        className="relative block w-[340px] max-w-full"
                        htmlFor={searchId}
                    >
                        <span className="sr-only">
                            Search clients, control numbers, and payees
                        </span>
                        <Search
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-500"
                            aria-hidden
                        />
                        <input
                            ref={desktopSearchRef}
                            id={searchId}
                            className="field h-10 pr-16 pl-9"
                            placeholder="Search clients, control no., payees…"
                            aria-keyshortcuts="Control+K"
                        />
                        <kbd className="pointer-events-none absolute top-1/2 right-2 -translate-y-1/2 rounded border border-zinc-200 bg-zinc-50 px-1.5 py-0.5 text-[10px] font-medium text-zinc-500">
                            Ctrl K
                        </kbd>
                    </label>
                    <div className="ml-auto flex items-center gap-3">
                        <p className="hidden items-center gap-1.5 text-xs font-medium text-emerald-700 xl:flex">
                            <span
                                className="size-1.5 rounded-full bg-emerald-500"
                                aria-hidden
                            />
                            Synced {syncedAt}
                        </p>
                        <NotificationsButton />
                        {user && (
                            <AccountButton
                                name={user.name}
                                initials={initials(user.name)}
                            />
                        )}
                    </div>
                </header>
                {breadcrumbs.length > 1 && (
                    <div className="border-b border-zinc-200 bg-white px-4 py-3 lg:px-8">
                        <Breadcrumbs breadcrumbs={breadcrumbs} />
                    </div>
                )}
                <main
                    id="main"
                    tabIndex={-1}
                    className="min-h-[calc(100vh-3.5rem)] outline-none"
                >
                    {children}
                </main>
            </div>
            <Dialog open={searchOpen} onOpenChange={setSearchOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Search</DialogTitle>
                    </DialogHeader>
                    <label className="grid gap-1.5 text-[13px] font-medium text-zinc-800">
                        Search clients, control numbers, and payees
                        <input
                            className="field"
                            placeholder="Search clients, control no., payees…"
                            autoFocus
                        />
                    </label>
                </DialogContent>
            </Dialog>
        </div>
    );
}

function NotificationsButton() {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className="relative inline-flex size-9 items-center justify-center rounded-md text-zinc-700 hover:bg-zinc-50"
                aria-label="Notifications"
            >
                <Bell className="size-4" />
                <span
                    className="absolute top-2 right-2 size-1.5 rounded-full bg-red-500"
                    aria-hidden
                />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-64 p-3">
                <p className="text-sm font-medium text-zinc-950">
                    Notifications
                </p>
                <p className="mt-1 text-[13px] text-zinc-500">
                    No notifications yet. Alerts will show up here.
                </p>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function AccountButton({ name, initials }: { name: string; initials: string }) {
    const { auth } = usePage().props;

    if (!auth.user) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className="inline-flex size-9 items-center justify-center rounded-full"
                aria-label={`Account menu for ${name}`}
            >
                <span className="flex size-8 items-center justify-center rounded-full bg-zinc-900 text-[11px] font-medium text-white">
                    {initials}
                </span>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-56">
                <UserMenuContent user={auth.user} />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
