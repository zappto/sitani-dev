import { Head, router, usePage } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import InputError from '@/components/input-error';
import Heading from '@/components/heading';
import { ConfirmActionSheet } from '@/components/confirm-action-sheet';
import { StatusBadge } from '@/components/admin/status-badge';
import { AdminPagination } from '@/components/admin/pagination';
import { AdminPageShell } from '@/components/admin/page-shell';
import { AdminEmptyState } from '@/components/admin/empty-state';
import admin from '@/routes/admin';
import type { AdminSeller, AdminSellersPage } from '@/types';

type Props = {
    sellers: AdminSellersPage;
};

function SellerCard({
    seller,
    onToggle,
}: {
    seller: AdminSeller;
    onToggle: (seller: AdminSeller) => void;
}): ReactElement {
    const isActive = seller.status === 'active';

    return (
        <li
            className="flex min-w-0 flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between"
            data-test="admin-seller-row"
        >
            <div className="min-w-0 space-y-2">
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="font-semibold break-words text-foreground">
                        {seller.seller_name}
                    </h2>
                    <StatusBadge
                        tone={isActive ? 'positive' : 'negative'}
                        label={seller.status_label}
                        testId="admin-seller-status"
                    />
                </div>
                <p className="text-sm break-words text-muted-foreground">
                    Akun: {seller.user.name} · {seller.user.email}
                </p>
                <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                    <span>Status akun</span>
                    <Badge variant="outline">{seller.user.status_label}</Badge>
                </div>
                <dl className="grid gap-1 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-muted-foreground">Kontak</dt>
                        <dd className="break-all text-foreground">
                            {seller.contact}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Lokasi</dt>
                        <dd className="break-words text-foreground">
                            {seller.location}
                        </dd>
                    </div>
                </dl>
            </div>

            <Button
                type="button"
                variant={isActive ? 'destructive' : 'default'}
                className="h-11 w-full shrink-0 sm:w-auto"
                onClick={() => {
                    onToggle(seller);
                }}
                data-test="admin-seller-status-button"
            >
                {isActive ? 'Tangguhkan Seller' : 'Aktifkan Seller'}
            </Button>
        </li>
    );
}

function SellerStatusSheet({
    selectedSeller,
    isProcessing,
    onOpenChange,
    onConfirm,
}: {
    selectedSeller: AdminSeller | null;
    isProcessing: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
}): ReactElement {
    const isSuspending = selectedSeller?.status === 'active';
    const sellerName = selectedSeller?.seller_name ?? 'Seller';

    return (
        <ConfirmActionSheet
            open={selectedSeller !== null}
            title={
                isSuspending ? 'Tangguhkan Seller ini?' : 'Aktifkan Seller ini?'
            }
            description={
                isSuspending
                    ? `${sellerName} tidak akan tampil di katalog dan profil publik sampai diaktifkan kembali.`
                    : `${sellerName} akan kembali tampil di katalog dan dapat mengelola produk.`
            }
            confirmLabel={
                isSuspending ? 'Tangguhkan Seller' : 'Aktifkan Seller'
            }
            confirmVariant={isSuspending ? 'destructive' : 'default'}
            isProcessing={isProcessing}
            sheetTestId="seller-status-sheet"
            cancelTestId="cancel-seller-status-button"
            confirmTestId="confirm-seller-status-button"
            onOpenChange={onOpenChange}
            onConfirm={onConfirm}
        />
    );
}

export default function AdminSellersIndex({ sellers }: Props): ReactElement {
    const [selectedSeller, setSelectedSeller] = useState<AdminSeller | null>(
        null,
    );
    const [isProcessing, setIsProcessing] = useState(false);
    const errors = usePage().props.errors;

    function confirmStatus(): void {
        if (selectedSeller === null) {
            return;
        }

        setIsProcessing(true);
        router.patch(
            admin.sellers.updateStatus.url(selectedSeller.id),
            {
                status:
                    selectedSeller.status === 'active' ? 'suspended' : 'active',
            },
            {
                preserveScroll: true,
                onFinish: () => {
                    setIsProcessing(false);
                    setSelectedSeller(null);
                },
            },
        );
    }

    return (
        <>
            <Head title="Manajemen Seller" />

            <AdminPageShell>
                <Heading
                    variant="small"
                    title="Manajemen Seller"
                    description="Pantau profil Seller dan atur status tampilnya di marketplace."
                />

                <InputError message={errors.status} />

                {sellers.data.length === 0 ? (
                    <AdminEmptyState
                        message="Belum ada Seller terdaftar."
                        testId="admin-sellers-empty"
                    />
                ) : (
                    <ul className="space-y-3">
                        {sellers.data.map((seller) => (
                            <SellerCard
                                key={seller.id}
                                seller={seller}
                                onToggle={setSelectedSeller}
                            />
                        ))}
                    </ul>
                )}

                <AdminPagination
                    prevUrl={sellers.links.prev}
                    nextUrl={sellers.links.next}
                    label="Navigasi halaman Seller"
                />

                <SellerStatusSheet
                    selectedSeller={selectedSeller}
                    isProcessing={isProcessing}
                    onOpenChange={(open) => {
                        if (!open && !isProcessing) {
                            setSelectedSeller(null);
                        }
                    }}
                    onConfirm={confirmStatus}
                />
            </AdminPageShell>
        </>
    );
}

AdminSellersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: admin.dashboard(),
        },
        {
            title: 'Seller',
            href: admin.sellers.index(),
        },
    ],
};
