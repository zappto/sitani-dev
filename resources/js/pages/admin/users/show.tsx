import { Head, Link, router, usePage } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { useState } from 'react';
import { AdminPageShell } from '@/components/admin/page-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { ConfirmActionSheet } from '@/components/confirm-action-sheet';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatOrderDateTime } from '@/lib/date';
import admin from '@/routes/admin';
import type { AdminSellerSummary, AdminUserDetail, UserStatus } from '@/types';

type Props = {
    user: AdminUserDetail;
    can_update_status: boolean;
};

function otherStatus(status: UserStatus): UserStatus {
    return status === 'active' ? 'suspended' : 'active';
}

function SellerInfo({ seller }: { seller: AdminSellerSummary }): ReactElement {
    return (
        <section
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="admin-user-seller-heading"
            data-test="admin-user-seller-info"
        >
            <h2
                id="admin-user-seller-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Profil Seller
            </h2>
            <dl className="grid gap-2 text-sm sm:grid-cols-2">
                <div>
                    <dt className="text-muted-foreground">Nama usaha</dt>
                    <dd className="font-medium break-words text-foreground">
                        {seller.seller_name}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Status Seller</dt>
                    <dd>
                        <StatusBadge
                            tone={
                                seller.status === 'active'
                                    ? 'positive'
                                    : 'negative'
                            }
                            label={seller.status_label}
                            testId="admin-user-seller-status"
                        />
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Kontak</dt>
                    <dd className="font-medium break-all text-foreground">
                        {seller.contact}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Lokasi</dt>
                    <dd className="font-medium break-words text-foreground">
                        {seller.location}
                    </dd>
                </div>
                {seller.description !== null && (
                    <div className="sm:col-span-2">
                        <dt className="text-muted-foreground">Deskripsi</dt>
                        <dd className="break-words text-foreground">
                            {seller.description}
                        </dd>
                    </div>
                )}
            </dl>
        </section>
    );
}

function AccountInfo({ user }: { user: AdminUserDetail }): ReactElement {
    const coordinates =
        user.latitude !== null && user.longitude !== null
            ? `${user.latitude}, ${user.longitude}`
            : 'Belum diatur';
    const registeredAt =
        user.created_at !== null
            ? formatOrderDateTime(user.created_at)
            : 'Tidak tersedia';

    return (
        <section
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="admin-user-account-heading"
        >
            <h2
                id="admin-user-account-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Informasi Akun
            </h2>
            <dl className="grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt className="text-muted-foreground">Email</dt>
                    <dd className="font-medium break-all text-foreground">
                        {user.email}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Telepon</dt>
                    <dd className="font-medium break-words text-foreground">
                        {user.phone ?? 'Belum diisi'}
                    </dd>
                </div>
                <div className="sm:col-span-2">
                    <dt className="text-muted-foreground">Alamat</dt>
                    <dd className="font-medium break-words text-foreground">
                        {user.address ?? 'Belum diisi'}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Koordinat</dt>
                    <dd className="font-medium break-words text-foreground">
                        {coordinates}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Terdaftar</dt>
                    <dd className="font-medium break-words text-foreground">
                        {registeredAt}
                    </dd>
                </div>
            </dl>
        </section>
    );
}

function UserStatusAction({ user }: { user: AdminUserDetail }): ReactElement {
    const [isOpen, setIsOpen] = useState(false);
    const [isProcessing, setIsProcessing] = useState(false);
    const errors = usePage().props.errors;
    const isActive = user.status === 'active';
    const nextStatus = otherStatus(user.status);
    const actionLabel = isActive ? 'Tangguhkan Akun' : 'Aktifkan Akun';

    function confirm(): void {
        setIsProcessing(true);
        router.patch(
            admin.users.updateStatus.url(user.id),
            { status: nextStatus },
            {
                preserveScroll: true,
                onFinish: () => {
                    setIsProcessing(false);
                    setIsOpen(false);
                },
            },
        );
    }

    return (
        <section
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="admin-user-action-heading"
        >
            <h2
                id="admin-user-action-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Tindakan Akun
            </h2>
            <p className="text-sm text-muted-foreground">
                {isActive
                    ? 'Akun yang ditangguhkan tidak dapat masuk hingga diaktifkan kembali.'
                    : 'Akun aktif dapat kembali masuk dan menggunakan fitur SITANI.'}
            </p>
            <Button
                type="button"
                variant={isActive ? 'destructive' : 'default'}
                className="h-12 w-full text-base font-semibold sm:h-11 sm:w-auto sm:text-[15px]"
                disabled={isProcessing}
                onClick={() => {
                    setIsOpen(true);
                }}
                data-test="admin-user-status-button"
            >
                {actionLabel}
            </Button>
            <InputError message={errors.status} />

            <ConfirmActionSheet
                open={isOpen}
                title={isActive ? 'Tangguhkan akun ini?' : 'Aktifkan akun ini?'}
                description={
                    isActive
                        ? `${user.name} tidak dapat masuk sampai akun diaktifkan kembali.`
                        : `${user.name} dapat kembali masuk ke SITANI.`
                }
                confirmLabel={actionLabel}
                confirmVariant={isActive ? 'destructive' : 'default'}
                isProcessing={isProcessing}
                sheetTestId="user-status-sheet"
                cancelTestId="cancel-user-status-button"
                confirmTestId="confirm-user-status-button"
                onOpenChange={(open) => {
                    if (!isProcessing) {
                        setIsOpen(open);
                    }
                }}
                onConfirm={confirm}
            />
        </section>
    );
}

export default function AdminUserShow({
    user,
    can_update_status,
}: Props): ReactElement {
    return (
        <>
            <Head title={`Pengguna ${user.name}`} />

            <AdminPageShell>
                <Link
                    href={admin.users.index()}
                    className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                >
                    Kembali ke daftar pengguna
                </Link>

                <div
                    className="space-y-5 sm:space-y-6"
                    data-test="admin-user-detail"
                >
                    <header className="space-y-2">
                        <div className="flex flex-wrap items-center gap-2">
                            <h1 className="text-xl font-semibold tracking-tight break-words sm:text-2xl">
                                {user.name}
                            </h1>
                            <Badge variant="outline">{user.role_label}</Badge>
                            <StatusBadge
                                tone={
                                    user.status === 'active'
                                        ? 'positive'
                                        : 'negative'
                                }
                                label={user.status_label}
                                testId="admin-user-status"
                            />
                        </div>
                        <p className="text-sm break-all text-muted-foreground">
                            {user.email}
                        </p>
                    </header>

                    <AccountInfo user={user} />

                    {user.seller !== null ? (
                        <SellerInfo seller={user.seller} />
                    ) : (
                        <p className="rounded-xl border border-dashed border-border bg-muted px-4 py-4 text-sm text-muted-foreground">
                            Pengguna ini belum memiliki profil Seller.
                        </p>
                    )}

                    {can_update_status ? (
                        <UserStatusAction user={user} />
                    ) : (
                        <p className="rounded-xl border border-border bg-muted px-4 py-3 text-sm text-muted-foreground">
                            Status akun sendiri tidak dapat diubah dari halaman
                            ini.
                        </p>
                    )}
                </div>
            </AdminPageShell>
        </>
    );
}

AdminUserShow.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: admin.dashboard(),
        },
        {
            title: 'Pengguna',
            href: admin.users.index(),
        },
    ],
};
