import { AppShell } from '@/components/app-shell';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    return <AppShell breadcrumbs={breadcrumbs}>{children}</AppShell>;
}
