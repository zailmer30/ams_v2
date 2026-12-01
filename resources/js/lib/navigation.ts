export type NavIconName =
    | 'dashboard'
    | 'intakes'
    | 'reports'
    | 'assistances'
    | 'payees'
    | 'fund-sources'
    | 'municipalities'
    | 'counter'
    | 'queue-display'
    | 'services'
    | 'users'
    | 'roles'
    | 'audit'
    | 'settings';

export type NavItemConfig = {
    title: string;
    href: string;
    icon: NavIconName;
    /** Shown when the user has any of these grants. Checked with can(). */
    anyOf: readonly string[];
    /** Real route from this PR or from the RBAC pull request. */
    available: boolean;
    badge?: 'awaiting-review';
};

export type NavGroupConfig = {
    label: string;
    items: readonly NavItemConfig[];
};

export const navigation: readonly NavGroupConfig[] = [
    {
        label: 'Workspace',
        items: [
            {
                title: 'Dashboard',
                href: '/dashboard',
                icon: 'dashboard',
                anyOf: ['dashboard.view'],
                available: true,
            },
            {
                title: 'General Intakes',
                href: '/intakes',
                icon: 'intakes',
                anyOf: ['intakes.view'],
                available: false,
                badge: 'awaiting-review',
            },
            {
                title: 'Reports',
                href: '/reports',
                icon: 'reports',
                anyOf: ['reports.view'],
                available: false,
            },
        ],
    },
    {
        label: 'Records',
        items: [
            {
                title: 'Assistances',
                href: '/assistances',
                icon: 'assistances',
                anyOf: ['assistances.view'],
                available: false,
            },
            {
                title: 'Payees',
                href: '/payees',
                icon: 'payees',
                anyOf: ['payees.view'],
                available: false,
            },
            {
                title: 'Fund Sources',
                href: '/fund-sources',
                icon: 'fund-sources',
                anyOf: ['fund_sources.view'],
                available: false,
            },
            {
                title: 'Municipalities',
                href: '/municipalities',
                icon: 'municipalities',
                anyOf: ['municipalities.view'],
                available: false,
            },
        ],
    },
    {
        label: 'Queuing',
        items: [
            {
                title: 'Counter',
                href: '/queue/counter',
                icon: 'counter',
                anyOf: ['queue.view', 'queue.serve', 'queue.issue'],
                available: false,
            },
            {
                title: 'Queue display',
                href: '/queue/display',
                icon: 'queue-display',
                anyOf: ['queue.view'],
                available: false,
            },
            {
                title: 'Services',
                href: '/queue/services',
                icon: 'services',
                anyOf: [
                    'queue_services.manage',
                    'counters.manage',
                    'queue_media.manage',
                    'devices.manage',
                ],
                available: false,
            },
        ],
    },
    {
        label: 'Administration',
        items: [
            {
                title: 'Users',
                href: '/users',
                icon: 'users',
                anyOf: ['users.view'],
                available: true,
            },
            {
                title: 'Roles & Permissions',
                href: '/roles',
                icon: 'roles',
                anyOf: ['roles.view'],
                available: true,
            },
            {
                title: 'Audit log',
                href: '/audit',
                icon: 'audit',
                anyOf: ['audit.view'],
                available: true,
            },
            {
                title: 'Settings',
                href: '/admin/settings',
                icon: 'settings',
                anyOf: ['settings.manage'],
                available: false,
            },
        ],
    },
];

export function visibleNavigation(
    groups: readonly NavGroupConfig[],
    canAccess: (permission: string) => boolean,
): NavGroupConfig[] {
    return groups
        .map((group) => ({
            label: group.label,
            items: group.items.filter((item) =>
                item.anyOf.some((permission) => canAccess(permission)),
            ),
        }))
        .filter((group) => group.items.length > 0);
}
