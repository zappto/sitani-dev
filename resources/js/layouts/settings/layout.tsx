import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profil',
        href: edit(),
        icon: null,
    },
    {
        title: 'Keamanan',
        href: editSecurity(),
        icon: null,
    },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <div className="px-4 py-6 sm:px-6">
            <Heading
                title="Pengaturan"
                description="Kelola profil dan keamanan akun Anda"
            />

            <div className="flex flex-col gap-6 lg:flex-row lg:gap-12">
                <aside className="w-full lg:w-48">
                    <nav
                        data-test="settings-tabs"
                        aria-label="Pengaturan"
                        className="flex gap-2 overflow-x-auto pb-1 lg:flex-col lg:gap-1 lg:pb-0"
                    >
                        {sidebarNavItems.map((item) => {
                            const isActive = isCurrentOrParentUrl(item.href);

                            return (
                                <Button
                                    key={item.title}
                                    size="sm"
                                    variant={isActive ? 'default' : 'ghost'}
                                    asChild
                                    className={cn(
                                        'h-auto min-h-11 shrink-0 rounded-full px-4 text-sm font-medium lg:w-full lg:justify-start lg:rounded-md',
                                        !isActive &&
                                            'text-muted-foreground hover:text-foreground',
                                    )}
                                >
                                    <Link
                                        href={item.href}
                                        data-test="settings-tab"
                                        aria-current={
                                            isActive ? 'page' : undefined
                                        }
                                    >
                                        {item.title}
                                    </Link>
                                </Button>
                            );
                        })}
                    </nav>
                </aside>

                <div className="min-w-0 flex-1 md:max-w-2xl">
                    <section className="space-y-10">{children}</section>
                </div>
            </div>
        </div>
    );
}
