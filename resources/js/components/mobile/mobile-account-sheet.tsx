import type { ReactElement } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import {
    Bell,
    ChartColumn,
    ClipboardList,
    Flag,
    Inbox,
    LayoutDashboard,
    LogOut,
    Package,
    ShieldCheck,
    Star,
    Store,
    Tags,
    UserRound,
    Users,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { UserInfo } from '@/components/user-info';
import { logout } from '@/routes';
import admin from '@/routes/admin';
import { index as notificationsIndex } from '@/routes/notifications';
import { index as ordersIndex } from '@/routes/orders';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { register as sellerRegister } from '@/routes/seller';
import { index as sellerOrdersIndex } from '@/routes/seller/orders';
import { index as sellerProducts } from '@/routes/seller/products';
import { index as sellerReports } from '@/routes/seller/reports';
import type { Auth } from '@/types';

type AccountSheetProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

type AccountLinkProps = {
    href: NonNullable<InertiaLinkProps['href']>;
    label: string;
    testId: string;
    onNavigate: () => void;
    children: ReactNode;
};

function AccountLink(props: AccountLinkProps) {
    return (
        <Button
            asChild
            variant="ghost"
            className="h-12 justify-start px-3 text-base"
        >
            <Link
                href={props.href}
                onClick={props.onNavigate}
                data-test={props.testId}
            >
                {props.children}
                {props.label}
            </Link>
        </Button>
    );
}

function AccountMenu({
    auth,
    onNavigate,
}: {
    auth: Auth;
    onNavigate: () => void;
}) {
    return (
        <>
            <AccountLink
                href={editProfile()}
                label="Profil"
                testId="mobile-account-profile"
                onNavigate={onNavigate}
            >
                <UserRound className="size-5" aria-hidden="true" />
            </AccountLink>
            <AccountLink
                href={editSecurity()}
                label="Keamanan"
                testId="mobile-account-security"
                onNavigate={onNavigate}
            >
                <ShieldCheck className="size-5" aria-hidden="true" />
            </AccountLink>
            <AccountLink
                href={ordersIndex()}
                label="Pesanan Saya"
                testId="mobile-account-orders"
                onNavigate={onNavigate}
            >
                <ClipboardList className="size-5" aria-hidden="true" />
            </AccountLink>
            <AccountLink
                href={notificationsIndex()}
                label="Notifikasi"
                testId="mobile-account-notifications"
                onNavigate={onNavigate}
            >
                <Bell className="size-5" aria-hidden="true" />
            </AccountLink>
            {auth.isSeller ? (
                <>
                    <AccountLink
                        href={sellerProducts()}
                        label="Produk Saya"
                        testId="mobile-account-seller-products"
                        onNavigate={onNavigate}
                    >
                        <Package className="size-5" aria-hidden="true" />
                    </AccountLink>
                    <AccountLink
                        href={sellerOrdersIndex()}
                        label="Pesanan Masuk"
                        testId="mobile-account-seller-orders"
                        onNavigate={onNavigate}
                    >
                        <Inbox className="size-5" aria-hidden="true" />
                    </AccountLink>
                    <AccountLink
                        href={sellerReports()}
                        label="Laporan Penjualan"
                        testId="mobile-account-seller-reports"
                        onNavigate={onNavigate}
                    >
                        <ChartColumn className="size-5" aria-hidden="true" />
                    </AccountLink>
                </>
            ) : (
                <AccountLink
                    href={sellerRegister()}
                    label="Jual di SITANI"
                    testId="mobile-account-seller-register"
                    onNavigate={onNavigate}
                >
                    <Store className="size-5" aria-hidden="true" />
                </AccountLink>
            )}
            {auth.isAdmin ? (
                <AdminAccountLinks onNavigate={onNavigate} />
            ) : null}
        </>
    );
}

function AdminAccountLinks({
    onNavigate,
}: {
    onNavigate: () => void;
}): ReactElement {
    return (
        <>
            <AccountLink
                href={admin.dashboard()}
                label="Dashboard Admin"
                testId="mobile-account-admin-dashboard"
                onNavigate={onNavigate}
            >
                <LayoutDashboard className="size-5" aria-hidden="true" />
            </AccountLink>
            <AccountLink
                href={admin.analytics.index()}
                label="Analitik"
                testId="mobile-account-admin-analytics"
                onNavigate={onNavigate}
            >
                <ChartColumn className="size-5" aria-hidden="true" />
            </AccountLink>
            <AccountLink
                href={admin.users.index()}
                label="Pengguna"
                testId="mobile-account-admin-users"
                onNavigate={onNavigate}
            >
                <Users className="size-5" aria-hidden="true" />
            </AccountLink>
            <AccountLink
                href={admin.sellers.index()}
                label="Seller"
                testId="mobile-account-admin-sellers"
                onNavigate={onNavigate}
            >
                <Store className="size-5" aria-hidden="true" />
            </AccountLink>
            <AccountLink
                href={admin.products.index()}
                label="Produk"
                testId="mobile-account-admin-products"
                onNavigate={onNavigate}
            >
                <Package className="size-5" aria-hidden="true" />
            </AccountLink>
            <AccountLink
                href={admin.categories.index()}
                label="Kategori"
                testId="mobile-account-admin-categories"
                onNavigate={onNavigate}
            >
                <Tags className="size-5" aria-hidden="true" />
            </AccountLink>
            <AccountLink
                href={admin.reports.index()}
                label="Laporan"
                testId="mobile-account-admin-reports"
                onNavigate={onNavigate}
            >
                <Flag className="size-5" aria-hidden="true" />
            </AccountLink>
            <AccountLink
                href={admin.reviews.index()}
                label="Ulasan"
                testId="mobile-account-admin-reviews"
                onNavigate={onNavigate}
            >
                <Star className="size-5" aria-hidden="true" />
            </AccountLink>
        </>
    );
}

export function MobileAccountSheet(
    props: AccountSheetProps,
): ReactElement | null {
    const { auth } = usePage<{ auth: Auth }>().props;

    if (!auth.user) {
        return null;
    }

    const close = () => {
        props.onOpenChange(false);
    };

    return (
        <Sheet open={props.open} onOpenChange={props.onOpenChange}>
            <SheetContent
                side="bottom"
                data-test="account-sheet"
                className="max-h-[85dvh] gap-0 overflow-y-auto rounded-t-2xl px-0 pb-[calc(0.75rem+env(safe-area-inset-bottom))]"
            >
                <div
                    aria-hidden="true"
                    className="mx-auto mt-2 h-1.5 w-10 rounded-full bg-border"
                />
                <SheetHeader className="px-5 pt-3 pb-4 text-left">
                    <SheetTitle className="sr-only">Menu akun</SheetTitle>
                    <SheetDescription className="sr-only">
                        Navigasi profil, keamanan, dan keluar akun
                    </SheetDescription>
                    <div className="flex items-center gap-3">
                        <UserInfo user={auth.user} showEmail />
                    </div>
                </SheetHeader>
                <Separator />
                <nav aria-label="Menu akun" className="grid gap-1 p-3">
                    <AccountMenu auth={auth} onNavigate={close} />
                </nav>
                <Separator />
                <div className="p-3">
                    <Button
                        type="button"
                        variant="ghost"
                        className="h-12 w-full justify-start px-3 text-base text-destructive hover:text-destructive"
                        data-test="logout-button"
                        onClick={() => {
                            close();
                            router.flushAll();
                            router.post(logout.url());
                        }}
                    >
                        <LogOut className="size-5" aria-hidden="true" />
                        Keluar
                    </Button>
                </div>
            </SheetContent>
        </Sheet>
    );
}
