import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { ErrorBoundary } from '@/components/error-boundary';
import { MobileAccountSheet } from '@/components/mobile/mobile-account-sheet';
import { MobileAppHeader } from '@/components/mobile/mobile-app-header';
import { MobileBottomNav } from '@/components/mobile/mobile-bottom-nav';
import type { AppLayoutProps, Auth } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    const [accountOpen, setAccountOpen] = useState(false);
    const page = usePage<{ auth: Auth }>();
    const { auth } = page.props;
    const lastBreadcrumb = breadcrumbs[breadcrumbs.length - 1];
    const title = lastBreadcrumb?.title ?? 'Beranda';
    const contentPadding = auth.user
        ? 'pb-[calc(5rem+env(safe-area-inset-bottom))] lg:pb-0'
        : 'pb-6';

    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent
                variant="sidebar"
                className={`min-w-0 overflow-x-clip ${contentPadding}`}
            >
                <MobileAppHeader
                    title={title}
                    onOpenAccount={() => {
                        setAccountOpen(true);
                    }}
                />
                <div className="hidden lg:block">
                    <AppSidebarHeader breadcrumbs={breadcrumbs} />
                </div>
                <ErrorBoundary resetKey={page.url}>{children}</ErrorBoundary>
            </AppContent>
            <MobileAccountSheet
                open={accountOpen}
                onOpenChange={setAccountOpen}
            />
            <MobileBottomNav
                onOpenAccount={() => {
                    setAccountOpen(true);
                }}
            />
        </AppShell>
    );
}
