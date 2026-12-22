import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';
import { RatingSummary } from '@/components/reviews/rating-summary';
import { Badge } from '@/components/ui/badge';
import { formatRupiah } from '@/lib/currency';
import { show } from '@/routes/products';
import type { CatalogProduct } from '@/types';

type Props = {
    product: CatalogProduct;
    isFirst: boolean;
};

const distanceFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 1,
});

function formatDistance(distanceKm: number): string {
    return distanceFormatter.format(distanceKm);
}

function ProductImage({
    product,
    isFirst,
}: {
    product: CatalogProduct;
    isFirst: boolean;
}) {
    if (product.image_url === null) {
        return (
            <div
                className="flex aspect-square w-full items-center justify-center rounded-lg border border-dashed border-border bg-muted text-xs text-muted-foreground sm:aspect-[4/3] sm:text-sm"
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
            loading={isFirst ? 'eager' : 'lazy'}
            fetchPriority={isFirst ? 'high' : undefined}
            className="aspect-square w-full rounded-lg border border-border object-cover sm:aspect-[4/3]"
            data-test="catalog-product-image"
        />
    );
}

export function CatalogProductCard({ product, isFirst }: Props): ReactElement {
    const stockLabel = product.is_orderable
        ? `Stok ${String(product.stock)} ${product.unit}`
        : 'Stok habis';

    return (
        <article
            className="relative flex h-full min-w-0 flex-row gap-3 rounded-xl border border-border bg-card p-3 shadow-sm transition-colors focus-within:border-primary-strong hover:border-primary-strong/50 sm:flex-col sm:gap-3 sm:p-4"
            data-test="catalog-product-card"
        >
            <div className="w-28 shrink-0 sm:w-full">
                <ProductImage product={product} isFirst={isFirst} />
            </div>

            <div className="flex min-w-0 flex-1 flex-col gap-1.5 sm:gap-2">
                <h2 className="text-[15px] font-semibold break-words text-foreground sm:text-base">
                    <Link
                        href={show(product.id)}
                        className="flex min-h-11 w-full items-center after:absolute after:inset-0"
                        data-test="catalog-product-link"
                    >
                        {product.name}
                    </Link>
                </h2>

                <p className="text-xs break-words text-muted-foreground">
                    {product.category?.name ?? 'Tanpa kategori'}
                </p>

                <p className="text-[15px] font-semibold text-primary-strong sm:text-base">
                    {formatRupiah(product.price)}
                    <span className="text-sm font-normal text-muted-foreground">
                        {' '}
                        / {product.unit}
                    </span>
                </p>

                <RatingSummary
                    average={product.rating_average}
                    count={product.rating_count}
                    testId="catalog-product-rating"
                    label={`Rating ${product.name}`}
                    size="compact"
                />

                <div className="mt-auto space-y-1 text-xs text-muted-foreground sm:text-sm">
                    {product.distance_km !== null && (
                        <p
                            className="font-medium break-words text-primary-strong"
                            data-test="catalog-product-distance"
                        >
                            ± {formatDistance(product.distance_km)} km dari
                            lokasi Anda
                        </p>
                    )}
                    <p className="break-words">Lokasi: {product.location}</p>
                    {product.seller_name !== null && (
                        <p className="break-words">
                            Penjual: {product.seller_name}
                        </p>
                    )}
                </div>

                <Badge
                    variant={product.is_orderable ? 'secondary' : 'destructive'}
                    className="mt-1"
                    data-test="catalog-product-stock"
                >
                    {stockLabel}
                </Badge>
            </div>
        </article>
    );
}
