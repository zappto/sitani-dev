import {
    ClipboardList,
    Inbox,
    LayoutGrid,
    LogIn,
    Package,
    PackageSearch,
    Store,
    Tags,
    UserPlus,
} from 'lucide-react';
import { dashboard, login, register } from '@/routes';
import { index as adminCategories } from '@/routes/admin/categories';
import { index as ordersIndex } from '@/routes/orders';
import { index as catalogIndex } from '@/routes/products';
import { index as sellerOrdersIndex } from '@/routes/seller/orders';
import { register as sellerRegister } from '@/routes/seller';
import { index as sellerProducts } from '@/routes/seller/products';
import type { Auth, NavItem } from '@/types';

export type AppNavItem = NavItem & {
    testId: string;
};

export function primaryNavigationItems(auth: Auth): AppNavItem[] {
    if (!auth.user) {
        return [
            {
                title: 'Katalog',
                href: catalogIndex(),
                icon: PackageSearch,
                testId: 'nav-catalog',
            },
            {
                title: 'Masuk',
                href: login(),
                icon: LogIn,
                testId: 'nav-login',
            },
        ];
    }

    const items: AppNavItem[] = [
        {
            title: 'Katalog',
            href: catalogIndex(),
            icon: PackageSearch,
            testId: 'nav-catalog',
        },
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
            testId: 'nav-dashboard',
        },
        {
            title: 'Pesanan Saya',
            href: ordersIndex(),
            icon: ClipboardList,
            testId: 'nav-orders',
        },
    ];

    if (auth.isSeller) {
        items.push(
            {
                title: 'Produk Saya',
                href: sellerProducts(),
                icon: Package,
                testId: 'nav-seller-products',
            },
            {
                title: 'Pesanan Masuk',
                href: sellerOrdersIndex(),
                icon: Inbox,
                testId: 'nav-seller-orders',
            },
        );
    } else {
        items.push({
            title: 'Jual di SITANI',
            href: sellerRegister(),
            icon: Store,
            testId: 'nav-seller-register',
        });
    }

    if (auth.isAdmin) {
        items.push({
            title: 'Kategori',
            href: adminCategories(),
            icon: Tags,
            testId: 'nav-admin-categories',
        });
    }

    return items;
}

export function bottomNavigationItems(auth: Auth): AppNavItem[] {
    if (!auth.user) {
        return [
            {
                title: 'Katalog',
                href: catalogIndex(),
                icon: PackageSearch,
                testId: 'mobile-nav-catalog',
            },
            {
                title: 'Masuk',
                href: login(),
                icon: LogIn,
                testId: 'mobile-nav-login',
            },
            {
                title: 'Daftar',
                href: register(),
                icon: UserPlus,
                testId: 'mobile-nav-register',
            },
        ];
    }

    return [
        {
            title: 'Beranda',
            href: dashboard(),
            icon: LayoutGrid,
            testId: 'mobile-nav-dashboard',
        },
        {
            title: 'Katalog',
            href: catalogIndex(),
            icon: PackageSearch,
            testId: 'mobile-nav-catalog',
        },
        auth.isSeller
            ? {
                  title: 'Produk',
                  href: sellerProducts(),
                  icon: Package,
                  testId: 'mobile-nav-seller',
              }
            : {
                  title: 'Jual',
                  href: sellerRegister(),
                  icon: Store,
                  testId: 'mobile-nav-seller',
              },
    ];
}
