import { Link, usePage } from '@inertiajs/react';
import { Home, Package, PackageSearch, Store, User } from 'lucide-react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as catalogIndex } from '@/routes/products';
import { register as sellerRegister } from '@/routes/seller';
import { index as sellerProducts } from '@/routes/seller/products';
import type { Auth } from '@/types';

type Props = {
    onOpenAccount: () => void;
};

export function MobileBottomNav({ onOpenAccount }: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const { currentUrl, isCurrentOrParentUrl } = useCurrentUrl();

    if (!auth.user || /^\/products\/[^/]+$/.test(currentUrl)) {
        return null;
    }

    const items = [
        {
            key: 'beranda',
            title: 'Beranda',
            href: dashboard(),
            icon: Home,
        },
        {
            key: 'katalog',
            title: 'Katalog',
            href: catalogIndex(),
            icon: PackageSearch,
        },
        auth.isSeller
            ? {
                  key: 'produk',
                  title: 'Produk',
                  href: sellerProducts(),
                  icon: Package,
              }
            : {
                  key: 'jual',
                  title: 'Jual',
                  href: sellerRegister(),
                  icon: Store,
              },
    ] as const;

    return (
        <nav
            data-test="mobile-bottom-nav"
            aria-label="Navigasi utama"
            className="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-background pb-safe lg:hidden"
        >
            <ul className="grid grid-cols-4">
                {items.map((item) => {
                    const isActive = isCurrentOrParentUrl(item.href);
                    const Icon = item.icon;

                    return (
                        <li key={item.key} className="relative flex">
                            <Link
                                href={item.href}
                                prefetch
                                data-test="mobile-nav-item"
                                aria-current={isActive ? 'page' : undefined}
                                className={cn(
                                    'relative flex min-h-16 flex-1 flex-col items-center justify-center gap-1 px-2 py-2 text-xs font-medium transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                                    isActive
                                        ? 'text-primary-strong'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {isActive ? (
                                    <span
                                        aria-hidden="true"
                                        className="absolute top-0 h-0.5 w-8 rounded-full bg-primary-strong"
                                    />
                                ) : null}
                                <Icon className="size-5" aria-hidden="true" />
                                <span>{item.title}</span>
                            </Link>
                        </li>
                    );
                })}

                <li className="relative flex">
                    <button
                        type="button"
                        onClick={onOpenAccount}
                        data-test="mobile-nav-item"
                        className="flex min-h-16 flex-1 flex-col items-center justify-center gap-1 px-2 py-2 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    >
                        <User className="size-5" aria-hidden="true" />
                        <span>Akun</span>
                    </button>
                </li>
            </ul>
        </nav>
    );
}
