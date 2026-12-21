import { Head, router, usePage } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { useState } from 'react';
import { AdminEmptyState } from '@/components/admin/empty-state';
import { AdminPageShell } from '@/components/admin/page-shell';
import { AdminPagination } from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { ConfirmActionSheet } from '@/components/confirm-action-sheet';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/currency';
import admin from '@/routes/admin';
import type {
    AdminProduct,
    AdminProductSeller,
    AdminProductsPage,
} from '@/types';

type Props = {
    products: AdminProductsPage;
};

function ProductSellerInfo({
    seller,
}: {
    seller: AdminProductSeller | null;
}): ReactElement {
    if (seller === null) {
        return (
            <p className="text-sm text-muted-foreground">
                Informasi Seller tidak tersedia.
            </p>
        );
    }

    return (
        <div className="space-y-1 rounded-lg bg-muted px-3 py-2 text-sm">
            <p className="text-muted-foreground">Seller</p>
            <p
                className="font-medium break-words text-foreground"
                data-test="admin-product-seller-name"
            >
                {seller.seller_name}
            </p>
            <p className="break-words text-muted-foreground">
                {[seller.contact, seller.location]
                    .filter((value): value is string => value !== null)
                    .join(' · ') || 'Kontak belum tersedia'}
            </p>
            {seller.status_label !== null && (
                <Badge
                    variant={
                        seller.status === 'active' ? 'secondary' : 'destructive'
                    }
                >
                    Seller {seller.status_label}
                </Badge>
            )}
        </div>
    );
}

function ProductImage({ product }: { product: AdminProduct }): ReactElement {
    if (product.image_url === null) {
        return (
            <div
                className="flex size-20 shrink-0 items-center justify-center rounded-lg border border-dashed border-border bg-muted text-center text-xs text-muted-foreground"
                aria-label={`${product.name} belum memiliki foto`}
            >
                Tanpa foto
            </div>
        );
    }

    return (
        <img
            src={product.image_url}
            alt={`Foto ${product.name}`}
            width={80}
            height={80}
            loading="lazy"
            className="size-20 shrink-0 rounded-lg border border-border object-cover"
        />
    );
}

function ProductCard({
    product,
    onTakedown,
}: {
    product: AdminProduct;
    onTakedown: (product: AdminProduct) => void;
}): ReactElement {
    const isActive = product.status === 'active';

    return (
        <li
            className="flex min-w-0 flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-sm"
            data-test="admin-product-row"
        >
            <div className="flex min-w-0 gap-3">
                <ProductImage product={product} />
                <div className="min-w-0 flex-1 space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className="font-semibold break-words text-foreground">
                            {product.name}
                        </h2>
                        <StatusBadge
                            tone={isActive ? 'positive' : 'neutral'}
                            label={product.status_label}
                            testId="admin-product-status"
                        />
                    </div>
                    <p className="text-sm text-muted-foreground">
                        {product.category?.name ?? 'Tanpa kategori'}
                    </p>
                    <p className="text-base font-semibold text-primary-strong">
                        {formatRupiah(product.price)}
                        <span className="text-sm font-normal text-muted-foreground">
                            {' '}
                            / {product.unit}
                        </span>
                    </p>
                    <p className="text-sm text-muted-foreground">
                        {product.stock > 0
                            ? `Stok ${String(product.stock)} ${product.unit}`
                            : 'Stok habis'}{' '}
                        · {product.location}
                    </p>
                </div>
            </div>

            <div className="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                <ProductSellerInfo seller={product.seller} />
                {isActive && (
                    <Button
                        type="button"
                        variant="destructive"
                        className="h-11 w-full shrink-0 sm:w-auto"
                        onClick={() => {
                            onTakedown(product);
                        }}
                        data-test="admin-product-takedown-button"
                    >
                        Nonaktifkan Produk
                    </Button>
                )}
            </div>
        </li>
    );
}

export default function AdminProductsIndex({ products }: Props): ReactElement {
    const [selectedProduct, setSelectedProduct] = useState<AdminProduct | null>(
        null,
    );
    const [isProcessing, setIsProcessing] = useState(false);
    const errors = usePage().props.errors;

    function confirmTakedown(): void {
        if (selectedProduct === null) {
            return;
        }

        setIsProcessing(true);
        router.patch(
            admin.products.takedown.url(selectedProduct.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    setIsProcessing(false);
                    setSelectedProduct(null);
                },
            },
        );
    }

    return (
        <>
            <Head title="Manajemen Produk" />

            <AdminPageShell>
                <Heading
                    variant="small"
                    title="Manajemen Produk"
                    description="Tinjau seluruh produk, informasi Seller, dan nonaktifkan produk yang melanggar ketentuan."
                />

                <InputError message={errors.status} />

                {products.data.length === 0 ? (
                    <AdminEmptyState
                        message="Belum ada produk yang ditawarkan."
                        testId="admin-products-empty"
                    />
                ) : (
                    <ul className="space-y-3">
                        {products.data.map((product) => (
                            <ProductCard
                                key={product.id}
                                product={product}
                                onTakedown={setSelectedProduct}
                            />
                        ))}
                    </ul>
                )}

                <AdminPagination
                    prevUrl={products.links.prev}
                    nextUrl={products.links.next}
                    label="Navigasi halaman produk"
                />

                <ConfirmActionSheet
                    open={selectedProduct !== null}
                    title="Nonaktifkan produk ini?"
                    description={`${selectedProduct?.name ?? 'Produk'} tidak akan tampil di katalog publik. Data pesanan lama tetap tersimpan.`}
                    confirmLabel="Nonaktifkan Produk"
                    isProcessing={isProcessing}
                    sheetTestId="product-takedown-sheet"
                    cancelTestId="cancel-product-takedown-button"
                    confirmTestId="confirm-product-takedown-button"
                    onOpenChange={(open) => {
                        if (!open && !isProcessing) {
                            setSelectedProduct(null);
                        }
                    }}
                    onConfirm={confirmTakedown}
                />
            </AdminPageShell>
        </>
    );
}

AdminProductsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: admin.dashboard(),
        },
        {
            title: 'Produk',
            href: admin.products.index(),
        },
    ],
};
