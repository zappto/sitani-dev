import { Head, Link, usePage } from '@inertiajs/react';
import { ShieldCheck, Store, UserRound } from 'lucide-react';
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
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import { register as sellerRegister } from '@/routes/seller';
import type { Auth } from '@/types';

export default function Dashboard() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const user = auth.user;
    const userName = user?.name ?? '';
    const isAdmin = user?.role === 'admin';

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
                            {userName}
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

                <div className="grid gap-4 sm:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Jual hasil panen
                            </CardTitle>
                            <CardDescription>
                                Lengkapi profil Seller untuk mulai menawarkan
                                produk Anda.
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
                                    <Store
                                        className="size-4"
                                        aria-hidden="true"
                                    />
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
                                    <UserRound
                                        className="size-4"
                                        aria-hidden="true"
                                    />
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
                </div>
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
