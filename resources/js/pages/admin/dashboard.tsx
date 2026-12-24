import { Head, Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import {
    ChartColumn,
    Flag,
    LayoutDashboard,
    Package,
    Store,
    Tags,
    Users,
} from 'lucide-react';
import { AdminPageShell } from '@/components/admin/page-shell';
import admin from '@/routes/admin';
import type { AdminDashboardSummary } from '@/types';

type Props = {
    summary: AdminDashboardSummary;
};

type SummaryItem = {
    label: string;
    value: number;
    testId: string;
};

function SummaryCards({ summary }: Props): ReactElement {
    const items: SummaryItem[] = [
        {
            label: 'Pengguna',
            value: summary.users,
            testId: 'admin-stat-users',
        },
        {
            label: 'Seller Aktif',
            value: summary.active_sellers,
            testId: 'admin-stat-active-sellers',
        },
        {
            label: 'Produk Aktif',
            value: summary.active_products,
            testId: 'admin-stat-active-products',
        },
        {
            label: 'Laporan Terbuka',
            value: summary.open_reports,
            testId: 'admin-stat-open-reports',
        },
    ];

    return (
        <section aria-labelledby="admin-summary-heading" className="space-y-3">
            <h2 id="admin-summary-heading" className="text-base font-semibold">
                Ringkasan Platform
            </h2>
            <dl className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                {items.map((item) => (
                    <div
                        key={item.testId}
                        className="min-w-0 rounded-xl border border-border bg-card p-4 shadow-sm"
                    >
                        <dt className="text-sm break-words text-muted-foreground">
                            {item.label}
                        </dt>
                        <dd
                            className="mt-1 text-2xl font-semibold tracking-tight text-foreground"
                            data-test={item.testId}
                        >
                            {item.value}
                        </dd>
                    </div>
                ))}
            </dl>
        </section>
    );
}

type AdminShortcut = {
    label: string;
    description: string;
    href: ReturnType<typeof admin.dashboard>;
    testId: string;
    icon: typeof Users;
};

function AdminShortcuts(): ReactElement {
    const shortcuts: AdminShortcut[] = [
        {
            label: 'Analitik',
            description: 'Pantau metrik agregat bisnis dan operasional.',
            href: admin.analytics.index(),
            testId: 'admin-analytics-link',
            icon: ChartColumn,
        },
        {
            label: 'Pengguna',
            description: 'Lihat dan kelola status akun pengguna.',
            href: admin.users.index(),
            testId: 'admin-users-link',
            icon: Users,
        },
        {
            label: 'Seller',
            description: 'Pantau dan atur status profil Seller.',
            href: admin.sellers.index(),
            testId: 'admin-sellers-link',
            icon: Store,
        },
        {
            label: 'Produk',
            description: 'Tinjau produk dan turunkan produk melanggar.',
            href: admin.products.index(),
            testId: 'admin-products-link',
            icon: Package,
        },
        {
            label: 'Kategori',
            description: 'Kelola kategori produk pertanian.',
            href: admin.categories.index(),
            testId: 'admin-categories-link',
            icon: Tags,
        },
        {
            label: 'Laporan',
            description: 'Tinjau dan tangani laporan produk pengguna.',
            href: admin.reports.index(),
            testId: 'admin-reports-link',
            icon: Flag,
        },
    ];

    return (
        <section
            aria-labelledby="admin-shortcuts-heading"
            className="space-y-3"
        >
            <h2
                id="admin-shortcuts-heading"
                className="text-base font-semibold"
            >
                Menu Administrasi
            </h2>
            <div className="grid gap-3 sm:grid-cols-2">
                {shortcuts.map(
                    ({ label, description, href, testId, icon: Icon }) => (
                        <Link
                            key={testId}
                            href={href}
                            data-test={testId}
                            className="flex min-h-16 min-w-0 items-start gap-3 rounded-xl border border-border bg-card p-4 shadow-sm transition-colors hover:border-primary-strong focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        >
                            <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-secondary text-secondary-foreground">
                                <Icon className="size-5" aria-hidden="true" />
                            </span>
                            <span className="min-w-0 space-y-1">
                                <span className="block font-semibold break-words text-foreground">
                                    {label}
                                </span>
                                <span className="block text-sm break-words text-muted-foreground">
                                    {description}
                                </span>
                            </span>
                        </Link>
                    ),
                )}
            </div>
        </section>
    );
}

export default function AdminDashboard({ summary }: Props): ReactElement {
    return (
        <>
            <Head title="Dashboard Admin" />

            <AdminPageShell>
                <header className="space-y-1">
                    <p className="inline-flex items-center gap-2 text-sm text-muted-foreground">
                        <LayoutDashboard
                            className="size-4"
                            aria-hidden="true"
                        />
                        Administrasi SITANI
                    </p>
                    <h1 className="text-xl font-semibold tracking-tight sm:text-2xl">
                        Dashboard Admin
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Pantau aktivitas platform dan kelola data penting
                        SITANI.
                    </p>
                </header>

                <SummaryCards summary={summary} />
                <AdminShortcuts />
            </AdminPageShell>
        </>
    );
}

AdminDashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: admin.dashboard(),
        },
    ],
};
