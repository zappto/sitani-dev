import { Head, Link, usePage } from '@inertiajs/react';
import {
    ClipboardList,
    Inbox,
    ShieldCheck,
    Store,
    UserRound,
} from 'lucide-react';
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
import { index as ordersIndex } from '@/routes/orders';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { register as sellerRegister } from '@/routes/seller';
import { index as sellerOrdersIndex } from '@/routes/seller/orders';
import type { Auth } from '@/types';

function OrdersShortcuts({ auth }: { auth: Auth }) {
    return (
        <Card className="sm:col-span-2">
            <CardHeader>
                <CardTitle className="text-base">Pesanan</CardTitle>
                <CardDescription>
                    Pantau pesanan pembelian dan pesanan masuk untuk produk
                    Anda.
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <Button
                    asChild
                    variant="outline"
                    className="h-12 w-full text-[15px] font-semibold sm:w-auto"
                >
                    <Link
                        href={ordersIndex()}
                        data-test="dashboard-orders-link"
                    >
                        <ClipboardList className="size-4" aria-hidden="true" />
                        Pesanan Saya
                    </Link>
                </Button>
                {auth.isSeller && (
                    <Button
                        asChild
                        variant="outline"
                        className="h-12 w-full text-[15px] font-semibold sm:w-auto"
                    >
                        <Link
                            href={sellerOrdersIndex()}
                            data-test="dashboard-seller-orders-link"
                        >
                            <Inbox className="size-4" aria-hidden="true" />
                            Pesanan Masuk
                        </Link>
                    </Button>
                )}
            </CardContent>
        </Card>
    );
}

function DashboardShortcuts() {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">
                        Jual hasil panen
                    </CardTitle>
                    <CardDescription>
                        Lengkapi profil Seller untuk mulai menawarkan produk
                        Anda.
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
                            <ShieldCheck
                                className="size-4"
                                aria-hidden="true"
                            />
                            Keamanan
                        </Link>
                    </Button>
                </CardContent>
            </Card>

            <OrdersShortcuts auth={auth} />
        </div>
    );
}

export default function Dashboard() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const user = auth.user;

    if (user === null) {
        return null;
    }

    const isAdmin = auth.isAdmin;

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
                        <Badge variant={isAdmin ? 'default' : 'secondary'}>
                            {isAdmin ? 'Admin' : 'Pembeli'}
                        </Badge>
                    </div>
                    <p className="text-sm leading-relaxed text-muted-foreground">
                        Kelola akun dan aktivitas jual beli hasil pertanian Anda
                        dari ponsel.
                    </p>
                </section>

                <DashboardShortcuts />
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
