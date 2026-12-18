import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import ProductController from '@/actions/App/Http/Controllers/Seller/ProductController';
import Heading from '@/components/heading';
import { DeactivateProductDialog } from '@/components/seller/deactivate-product-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/currency';
import { create, edit, index } from '@/routes/seller/products';
import type { ManagedProductSummary, ManagedProductsPage } from '@/types';

type Props = {
    products: ManagedProductsPage;
};

function ProductImage({ product }: { product: ManagedProductSummary }) {
    if (product.image_url === null) {
        return (
            <div
                className="flex h-36 w-full items-center justify-center rounded-lg border border-dashed border-border bg-muted text-sm text-muted-foreground sm:h-40"
                aria-label={`${product.name} belum memiliki foto`}
            >
                Belum ada foto
            </div>
        );
    }

    return (
        <img
            src={product.image_url}
            alt={`Foto ${product.name}`}
            width={640}
            height={480}
            loading="lazy"
            className="h-36 w-full rounded-lg border border-border object-cover sm:h-40"
            data-test="product-image-display"
        />
    );
}

function ProductCard({
    product,
    onDeactivate,
}: {
    product: ManagedProductSummary;
    onDeactivate: (product: ManagedProductSummary) => void;
}) {
    return (
        <li
            className="flex min-w-0 flex-col gap-3 rounded-xl border border-border bg-card p-3 shadow-sm sm:gap-4 sm:p-4"
            data-test="product-row"
        >
            <ProductImage product={product} />

            <div className="min-w-0 flex-1 space-y-2">
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="font-semibold break-words text-foreground">
                        {product.name}
                    </h2>
                    <Badge
                        variant={
                            product.status === 'active'
                                ? 'default'
                                : 'secondary'
                        }
                        data-test="product-status"
                    >
                        {product.status === 'active' ? 'Aktif' : 'Nonaktif'}
                    </Badge>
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

                <p
                    className={
                        product.stock === 0
                            ? 'text-sm font-medium text-destructive'
                            : 'text-sm text-muted-foreground'
                    }
                    data-test="product-stock-label"
                >
                    {product.stock === 0
                        ? 'Stok habis'
                        : `Stok ${String(product.stock)} ${product.unit}`}
                </p>
            </div>

            <div className="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                <Button
                    variant="outline"
                    asChild
                    className="h-11 w-full sm:w-auto"
                >
                    <Link href={edit(product)} data-test="edit-product-link">
                        Ubah
                    </Link>
                </Button>
                {product.status === 'active' && (
                    <Button
                        type="button"
                        variant="destructive"
                        className="h-11 w-full sm:w-auto"
                        onClick={() => {
                            onDeactivate(product);
                        }}
                        data-test="deactivate-product-button"
                    >
                        Nonaktifkan
                    </Button>
                )}
            </div>
        </li>
    );
}

export default function ProductsIndex({ products }: Props) {
    const [productToDeactivate, setProductToDeactivate] =
        useState<ManagedProductSummary | null>(null);
    const [isDeactivating, setIsDeactivating] = useState(false);

    const prevUrl = products.links.prev;
    const nextUrl = products.links.next;

    function confirmDeactivate(): void {
        if (productToDeactivate === null) {
            return;
        }

        router.delete(ProductController.destroy.url(productToDeactivate), {
            preserveScroll: true,
            onStart: () => {
                setIsDeactivating(true);
            },
            onFinish: () => {
                setIsDeactivating(false);
                setProductToDeactivate(null);
            },
        });
    }

    return (
        <>
            <Head title="Produk Saya" />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-5xl min-w-0 space-y-5 sm:space-y-6">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <Heading
                            variant="small"
                            title="Produk Saya"
                            description="Kelola produk hasil pertanian yang Anda tawarkan."
                        />
                        <Button
                            asChild
                            className="h-12 w-full shrink-0 sm:h-11 sm:w-auto"
                        >
                            <Link href={create()} data-test="add-product-link">
                                Tambah Produk
                            </Link>
                        </Button>
                    </div>

                    {products.data.length === 0 ? (
                        <p
                            className="rounded-lg border border-dashed border-border bg-muted px-4 py-8 text-center text-sm text-muted-foreground"
                            data-test="empty-products-state"
                        >
                            Belum ada produk. Tambahkan produk pertama Anda.
                        </p>
                    ) : (
                        <ul className="grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3">
                            {products.data.map((product) => (
                                <ProductCard
                                    key={product.id}
                                    product={product}
                                    onDeactivate={setProductToDeactivate}
                                />
                            ))}
                        </ul>
                    )}

                    {(prevUrl !== null || nextUrl !== null) && (
                        <nav
                            aria-label="Navigasi halaman produk"
                            className="flex items-center justify-between text-sm"
                        >
                            {prevUrl !== null ? (
                                <Link
                                    href={prevUrl}
                                    className="inline-flex min-h-11 items-center text-primary-strong underline underline-offset-4"
                                >
                                    Sebelumnya
                                </Link>
                            ) : (
                                <span />
                            )}
                            {nextUrl !== null && (
                                <Link
                                    href={nextUrl}
                                    className="inline-flex min-h-11 items-center text-primary-strong underline underline-offset-4"
                                >
                                    Berikutnya
                                </Link>
                            )}
                        </nav>
                    )}
                </div>
            </div>

            <DeactivateProductDialog
                open={productToDeactivate !== null}
                productName={productToDeactivate?.name ?? ''}
                isProcessing={isDeactivating}
                onOpenChange={(open) => {
                    if (!open && !isDeactivating) {
                        setProductToDeactivate(null);
                    }
                }}
                onConfirm={confirmDeactivate}
            />
        </>
    );
}

ProductsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Produk Saya',
            href: index(),
        },
    ],
};
