import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactElement } from 'react';
import {
    ChartColumn,
    Package,
    ShieldCheck,
    Store,
    UserRound,
} from 'lucide-react';
import { DashboardNotificationsSection } from '@/components/dashboard/notifications-section';
import { RecentOrdersSection } from '@/components/dashboard/recent-orders-section';
import { StatCard } from '@/components/dashboard/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes';
import { index as ordersIndex, show as orderShow } from '@/routes/orders';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { register as sellerRegister } from '@/routes/seller';
import {
    index as sellerOrdersIndex,
    show as sellerOrderShow,
} from '@/routes/seller/orders';
import { index as sellerProductsIndex } from '@/routes/seller/products';
import { index as sellerReportsIndex } from '@/routes/seller/reports';
import type { Auth, DashboardProps } from '@/types';

function AccountShortcuts(): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Akun</CardTitle>
                <CardDescription>
                    Kelola data diri dan keamanan akun SITANI Anda.
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <Button
                    asChild
                    variant="outline"
                    className="h-12 w-full text-[15px] font-semibold sm:w-auto"
                >
                    <Link href={editProfile()}>
                        <UserRound className="size-4" aria-hidden="true" />
                        Profil
                    </Link>
                </Button>
                <Button
                    asChild
                    variant="outline"
                    className="h-12 w-full text-[15px] font-semibold sm:w-auto"
                >
                    <Link href={editSecurity()}>
                        <ShieldCheck className="size-4" aria-hidden="true" />
                        Keamanan
                    </Link>
                </Button>
            </CardContent>
        </Card>
    );
}

function SellerShortcut(): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Jual hasil panen</CardTitle>
                <CardDescription>
                    Lengkapi profil Seller untuk mulai menawarkan produk Anda.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <Button
                    asChild
                    className="h-12 w-full text-[15px] font-semibold sm:w-auto"
                >
                    <Link
                        href={sellerRegister()}
                        data-test="dashboard-seller-link"
                    >
                        <Store className="size-4" aria-hidden="true" />
                        Jual di SITANI
                    </Link>
                </Button>
            </CardContent>
        </Card>
    );
}

function BuyerSummary({
    summary,
}: Pick<DashboardProps, 'summary'>): ReactElement {
    return (
        <section aria-labelledby="buyer-summary-heading" className="space-y-3">
            <h2 id="buyer-summary-heading" className="text-base font-semibold">
                Ringkasan Pembelian
            </h2>
            <dl className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <StatCard
                    label="Total pesanan"
                    value={summary.buyer.total_orders}
                    testId="dashboard-buyer-total-orders"
                />
                <StatCard
                    label="Pesanan aktif"
                    value={summary.buyer.active_orders}
                    testId="dashboard-buyer-active-orders"
                />
                <StatCard
                    label="Pesanan selesai"
                    value={summary.buyer.completed_orders}
                    testId="dashboard-buyer-completed-orders"
                />
            </dl>
        </section>
    );
}

function SellerSummary({
    summary,
}: {
    summary: NonNullable<DashboardProps['summary']['seller']>;
}): ReactElement {
    return (
        <section aria-labelledby="seller-summary-heading" className="space-y-3">
            <h2 id="seller-summary-heading" className="text-base font-semibold">
                Ringkasan Penjualan
            </h2>
            <dl className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <StatCard
                    label="Produk aktif"
                    value={summary.active_products}
                    testId="dashboard-seller-active-products"
                />
                <StatCard
                    label="Stok habis"
                    value={summary.out_of_stock_products}
                    testId="dashboard-seller-out-of-stock-products"
                />
                <StatCard
                    label="Pesanan menunggu"
                    value={summary.pending_orders}
                    testId="dashboard-seller-pending-orders"
                />
                <StatCard
                    label="Total pesanan"
                    value={summary.total_orders}
                    testId="dashboard-seller-total-orders"
                />
            </dl>
        </section>
    );
}

function SellerProductsAction(): ReactElement {
    return (
        <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
            <Button
                asChild
                variant="outline"
                className="h-12 w-full text-[15px] font-semibold sm:w-auto"
            >
                <Link
                    href={sellerProductsIndex()}
                    data-test="dashboard-seller-products-link"
                >
                    <Package className="size-4" aria-hidden="true" />
                    Kelola Produk
                </Link>
            </Button>
            <Button
                asChild
                variant="outline"
                className="h-12 w-full text-[15px] font-semibold sm:w-auto"
            >
                <Link
                    href={sellerReportsIndex()}
                    data-test="dashboard-seller-report-link"
                >
                    <ChartColumn className="size-4" aria-hidden="true" />
                    Laporan Penjualan
                </Link>
            </Button>
        </div>
    );
}

export default function Dashboard({
    summary,
    buyer_recent_orders,
    seller_recent_orders,
    recent_notifications,
}: DashboardProps): ReactElement | null {
    const { auth, unreadNotificationsCount } = usePage<{
        auth: Auth;
        unreadNotificationsCount: number;
    }>().props;
    const user = auth.user;

    if (user === null) {
        return null;
    }

    const roleLabel = auth.isAdmin
        ? 'Admin'
        : auth.isSeller
          ? 'Seller'
          : 'Pembeli';
    const sellerSummary = auth.isSeller ? summary.seller : null;

    return (
        <>
            <Head title="Dashboard" />

            <div className="space-y-6 px-4 py-6 sm:px-6">
                <section
                    data-test="dashboard-welcome"
                    className="space-y-3 rounded-2xl border border-border bg-card p-5 shadow-sm sm:p-6"
                >
                    <p className="text-sm text-muted-foreground">
                        Selamat datang,
                    </p>
                    <div className="flex flex-wrap items-center gap-2">
                        <h1 className="text-2xl leading-tight font-semibold tracking-tight">
                            {user.name}
                        </h1>
                        <Badge variant={auth.isAdmin ? 'default' : 'secondary'}>
                            {roleLabel}
                        </Badge>
                    </div>
                    <p className="text-sm leading-relaxed text-muted-foreground">
                        Pantau pesanan, produk, dan notifikasi aktivitas SITANI
                        Anda dari satu tempat.
                    </p>
                </section>

                <BuyerSummary summary={summary} />

                <RecentOrdersSection
                    title="Pesanan Terbaru"
                    orders={buyer_recent_orders}
                    counterpartyLabel="Penjual"
                    detailHref={(order) => orderShow(order.id)}
                    emptyMessage="Belum ada pesanan. Temukan produk di katalog untuk mulai memesan."
                    emptyTestId="dashboard-buyer-orders-empty"
                    itemTestId="dashboard-buyer-order"
                    action={{
                        href: ordersIndex(),
                        label: 'Lihat semua pesanan',
                        testId: 'dashboard-orders-link',
                    }}
                />

                {sellerSummary !== null ? (
                    <section className="space-y-4" aria-label="Penjualan">
                        <SellerSummary summary={sellerSummary} />
                        <SellerProductsAction />
                        <RecentOrdersSection
                            title="Pesanan Masuk Terbaru"
                            orders={seller_recent_orders}
                            counterpartyLabel="Pembeli"
                            detailHref={(order) => sellerOrderShow(order.id)}
                            emptyMessage="Belum ada pesanan masuk untuk produk Anda."
                            emptyTestId="dashboard-seller-orders-empty"
                            itemTestId="dashboard-seller-order"
                            action={{
                                href: sellerOrdersIndex(),
                                label: 'Lihat semua pesanan masuk',
                                testId: 'dashboard-seller-orders-link',
                            }}
                        />
                    </section>
                ) : (
                    <SellerShortcut />
                )}

                <DashboardNotificationsSection
                    notifications={recent_notifications}
                    unreadCount={unreadNotificationsCount}
                />

                <AccountShortcuts />
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
