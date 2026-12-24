import {
    Bell,
    ChartColumn,
    ClipboardList,
    Flag,
    Inbox,
    LayoutDashboard,
    LayoutGrid,
    LogIn,
    Package,
    PackageSearch,
    Star,
    Store,
    Tags,
    UserPlus,
    Users,
} from 'lucide-react';
import { dashboard, login, register } from '@/routes';
import admin from '@/routes/admin';
import { index as notificationsIndex } from '@/routes/notifications';
import { index as ordersIndex } from '@/routes/orders';
import { index as catalogIndex } from '@/routes/products';
import { index as sellerOrdersIndex } from '@/routes/seller/orders';
import { register as sellerRegister } from '@/routes/seller';
import { index as sellerProducts } from '@/routes/seller/products';
import { index as sellerReports } from '@/routes/seller/reports';
import type { Auth, NavItem } from '@/types';

export type AppNavItem = NavItem & {
    testId: string;
};

export function adminNavigationItems(): AppNavItem[] {
    return [
        {
            title: 'Dashboard Admin',
            href: admin.dashboard(),
            icon: LayoutDashboard,
            testId: 'nav-admin-dashboard',
        },
        {
            title: 'Analitik',
            href: admin.analytics.index(),
            icon: ChartColumn,
            testId: 'nav-admin-analytics',
        },
        {
            title: 'Pengguna',
            href: admin.users.index(),
            icon: Users,
            testId: 'nav-admin-users',
        },
        {
            title: 'Seller',
            href: admin.sellers.index(),
            icon: Store,
            testId: 'nav-admin-sellers',
        },
        {
            title: 'Produk',
            href: admin.products.index(),
            icon: Package,
            testId: 'nav-admin-products',
        },
        {
            title: 'Kategori',
            href: admin.categories.index(),
            icon: Tags,
            testId: 'nav-admin-categories',
        },
        {
            title: 'Laporan',
            href: admin.reports.index(),
            icon: Flag,
            testId: 'nav-admin-reports',
        },
        {
            title: 'Ulasan',
            href: admin.reviews.index(),
            icon: Star,
            testId: 'nav-admin-reviews',
        },
    ];
}

export function primaryNavigationItems(
    auth: Auth,
    unreadNotificationsCount: number = 0,
): AppNavItem[] {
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
            title: 'Notifikasi',
            href: notificationsIndex(),
            icon: Bell,
            testId: 'nav-notifications',
            badge:
                unreadNotificationsCount > 0
                    ? unreadNotificationsCount
                    : undefined,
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
            {
                title: 'Laporan Penjualan',
                href: sellerReports(),
                icon: ChartColumn,
                testId: 'nav-seller-reports',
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
        items.push(...adminNavigationItems());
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
