import { Link } from '@inertiajs/react';
import { LayoutGrid, ScrollText, Shield, Users } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCan } from '@/lib/can';
import { dashboard } from '@/routes';
import { index as auditIndex } from '@/routes/audit';
import { index as rolesIndex } from '@/routes/roles';
import { index as usersIndex } from '@/routes/users';
import type { NavItem } from '@/types';

const footerNavItems: NavItem[] = [];

export function AppSidebar() {
    const can = useCan();
    const mainNavItems: NavItem[] = [];

    if (can('dashboard.view')) {
        mainNavItems.push({
            title: 'Dashboard',
            href: dashboard().url,
            icon: LayoutGrid,
        });
    }

    if (can('users.view')) {
        mainNavItems.push({
            title: 'Users',
            href: usersIndex().url,
            icon: Users,
        });
    }

    if (can('roles.view')) {
        mainNavItems.push({
            title: 'Roles',
            href: rolesIndex().url,
            icon: Shield,
        });
    }

    if (can('audit.view')) {
        mainNavItems.push({
            title: 'Audit log',
            href: auditIndex().url,
            icon: ScrollText,
        });
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
