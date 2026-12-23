import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { CatalogProductCard } from '@/components/catalog/catalog-product-card';
import { ProductReviewList } from '@/components/reviews/product-review-list';
import { RatingSummary } from '@/components/reviews/rating-summary';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/currency';
import { login } from '@/routes';
import { create as createOrder } from '@/routes/orders';
import { index } from '@/routes/products';
import { create as createReport } from '@/routes/reports';
import type { CatalogProduct, ProductDetail, ProductSeller } from '@/types';

type Props = {
    product: ProductDetail;
    recommendations: CatalogProduct[];
};

function ProductImage({ product }: { product: ProductDetail }) {
    if (product.image_url === null) {
        return (
            <div
                className="flex aspect-[4/3] w-full items-center justify-center rounded-xl border border-dashed border-border bg-muted text-sm text-muted-foreground"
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
            width={960}
            height={720}
            loading="eager"
            fetchPriority="high"
            className="aspect-[4/3] w-full rounded-xl border border-border object-cover"
            data-test="product-detail-image"
        />
    );
}

function StockUnavailableNotice() {
    return (
        <p className="text-sm font-medium text-destructive">
            Stok habis, produk belum dapat dipesan.
        </p>
    );
}

function GuestActions({ product }: { product: ProductDetail }) {
    return (
        <div className="space-y-3">
            <div className="flex gap-2 sm:flex-wrap sm:gap-3">
                {product.is_orderable && (
                    <Button
                        asChild
                        className="h-12 min-w-0 flex-1 basis-0 px-2 text-sm font-semibold sm:h-11 sm:flex-none sm:basis-auto sm:px-4"
                    >
                        <Link href={login()} data-test="order-product-link">
                            Pesan Produk
                        </Link>
                    </Button>
                )}
                <Button
                    variant="outline"
                    asChild
                    className="h-12 min-w-0 flex-1 basis-0 px-2 text-sm sm:h-11 sm:flex-none sm:basis-auto sm:px-4"
                >
                    <Link href={login()} data-test="whatsapp-contact-link">
                        Hubungi Penjual
                    </Link>
                </Button>
            </div>
            {!product.is_orderable && <StockUnavailableNotice />}
        </div>
    );
}

function AuthenticatedActions({ product }: { product: ProductDetail }) {
    const contactUrl = product.seller?.whatsapp_url ?? null;

    return (
        <div className="space-y-3">
            <div className="flex gap-2 sm:flex-wrap sm:gap-3">
                {product.is_orderable && (
                    <Button
                        asChild
                        className="h-12 min-w-0 flex-1 basis-0 px-2 text-sm font-semibold sm:h-11 sm:flex-none sm:basis-auto sm:px-4"
                    >
                        <Link
                            href={createOrder(product.id)}
                            data-test="order-product-link"
                        >
                            Pesan Produk
                        </Link>
                    </Button>
                )}
                {contactUrl !== null && (
                    <Button
                        variant="outline"
                        asChild
                        className="h-12 min-w-0 flex-1 basis-0 px-2 text-sm sm:h-11 sm:flex-none sm:basis-auto sm:px-4"
                    >
                        <a
                            href={contactUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            data-test="whatsapp-contact-link"
                        >
                            Hubungi Penjual
                        </a>
                    </Button>
                )}
            </div>

            {!product.is_orderable && <StockUnavailableNotice />}

            {contactUrl === null && (
                <p className="text-sm text-muted-foreground">
                    Kontak penjual belum tersedia.
                </p>
            )}
        </div>
    );
}

function ProductActions({ product }: { product: ProductDetail }) {
    const { auth } = usePage().props;

    if (!auth.user) {
        return <GuestActions product={product} />;
    }

    return <AuthenticatedActions product={product} />;
}

function SellerInformation({ seller }: { seller: ProductSeller | null }) {
    return (
        <section
            className="min-w-0 space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="seller-heading"
            data-test="seller-info"
        >
            <h2
                id="seller-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Informasi Penjual
            </h2>

            {seller === null ? (
                <p className="text-sm text-muted-foreground">
                    Informasi penjual belum tersedia.
                </p>
            ) : (
                <>
                    <p className="font-medium break-words text-foreground">
                        {seller.seller_name}
                    </p>
                    <RatingSummary
                        average={seller.rating_average}
                        count={seller.rating_count}
                        testId="seller-rating-summary"
                        label="Rating Seller"
                    />
                    {seller.description !== null && (
                        <p className="text-sm break-words text-muted-foreground">
                            {seller.description}
                        </p>
                    )}
                    <dl className="grid min-w-0 gap-2 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-muted-foreground">Kontak</dt>
                            <dd className="font-medium text-foreground">
                                {seller.contact}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground">Lokasi</dt>
                            <dd className="font-medium text-foreground">
                                {seller.location}
                            </dd>
                        </div>
                    </dl>
                    <Button
                        variant="outline"
                        asChild
                        className="h-12 min-w-0 flex-1 basis-0 px-2 text-sm sm:h-11 sm:flex-none sm:basis-auto sm:px-4"
                    >
                        <Link
                            href={seller.profile_url}
                            data-test="seller-profile-link"
                        >
                            Lihat profil penjual
                        </Link>
                    </Button>
                </>
            )}
        </section>
    );
}

function ProductDescription({
    product,
    canReport,
}: {
    product: ProductDetail;
    canReport: boolean;
}): ReactElement {
    return (
        <section
            className="min-w-0 space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="description-heading"
        >
            <h2
                id="description-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Deskripsi Produk
            </h2>
            <p
                className="text-sm break-words whitespace-pre-line text-muted-foreground"
                data-test="product-detail-description"
            >
                {product.description ?? 'Belum ada deskripsi produk.'}
            </p>
            {canReport && (
                <Link
                    href={createReport(product.id)}
                    className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                    data-test="report-product-link"
                >
                    Laporkan Produk
                </Link>
            )}
        </section>
    );
}

function ProductRecommendations({
    recommendations,
}: {
    recommendations: CatalogProduct[];
}): ReactElement {
    return (
        <section
            aria-labelledby="product-recommendations-heading"
            className="min-w-0 space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            data-test="product-recommendations"
        >
            <div className="space-y-1">
                <h2
                    id="product-recommendations-heading"
                    className="text-lg font-semibold tracking-tight"
                >
                    Produk Serupa
                </h2>
                <p className="text-sm text-muted-foreground">
                    Berdasarkan kategori, transaksi selesai, dan rating pembeli.
                    Tidak memakai data pribadi Anda.
                </p>
            </div>

            {recommendations.length === 0 ? (
                <p
                    className="rounded-lg border border-dashed border-border bg-muted px-4 py-6 text-center text-sm text-muted-foreground"
                    data-test="product-recommendations-empty"
                >
                    Belum ada produk lain yang dapat direkomendasikan.
                </p>
            ) : (
                <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    {recommendations.map((recommendation) => (
                        <li key={recommendation.id}>
                            <CatalogProductCard
                                product={recommendation}
                                isFirst={false}
                            />
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

export default function ProductShow({ product, recommendations }: Props) {
    const { auth } = usePage().props;
    const canReport = auth.user !== null && product.can_report;
    const stockLabel = product.is_orderable
        ? `Stok ${String(product.stock)} ${product.unit}`
        : 'Stok habis';

    return (
        <>
            <Head title={product.name} />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-5xl min-w-0 space-y-5 sm:space-y-6">
                    <Link
                        href={index()}
                        className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                    >
                        Kembali ke katalog
                    </Link>

                    <div className="grid gap-5 lg:grid-cols-2 lg:gap-6">
                        <ProductImage product={product} />

                        <section
                            className="space-y-4"
                            aria-labelledby="product-title"
                            data-test="product-detail"
                        >
                            <p className="text-sm text-muted-foreground">
                                {product.category?.name ?? 'Tanpa kategori'}
                            </p>

                            <h1
                                id="product-title"
                                className="text-xl font-semibold tracking-tight break-words sm:text-2xl"
                                data-test="product-detail-name"
                            >
                                {product.name}
                            </h1>

                            <p
                                className="text-xl font-semibold text-primary-strong sm:text-2xl"
                                data-test="product-detail-price"
                            >
                                {formatRupiah(product.price)}
                                <span className="text-base font-normal text-muted-foreground">
                                    {' '}
                                    / {product.unit}
                                </span>
                            </p>

                            <Badge
                                variant={
                                    product.is_orderable
                                        ? 'secondary'
                                        : 'destructive'
                                }
                                data-test="product-detail-stock"
                            >
                                {stockLabel}
                            </Badge>

                            <p
                                className="text-sm text-muted-foreground"
                                data-test="product-detail-location"
                            >
                                Lokasi produk: {product.location}
                            </p>

                            <RatingSummary
                                average={product.rating_average}
                                count={product.rating_count}
                                testId="product-rating-summary"
                                label="Rating produk"
                            />

                            <div
                                data-test="mobile-product-action-bar"
                                className="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-background/95 p-3 pb-[max(0.75rem,env(safe-area-inset-bottom,0px))] shadow-lg backdrop-blur-sm lg:static lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none lg:backdrop-blur-none"
                            >
                                <ProductActions product={product} />
                            </div>
                        </section>
                    </div>

                    <div className="grid gap-5 lg:grid-cols-2 lg:gap-6">
                        <ProductDescription
                            product={product}
                            canReport={canReport}
                        />
                        <SellerInformation seller={product.seller} />
                    </div>

                    <ProductRecommendations recommendations={recommendations} />

                    <section
                        className="min-w-0 space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
                        aria-labelledby="product-reviews-heading"
                    >
                        <h2
                            id="product-reviews-heading"
                            className="text-lg font-semibold tracking-tight"
                        >
                            Ulasan Pembeli
                        </h2>
                        <ProductReviewList reviews={product.reviews} />
                    </section>
                </div>
            </div>
        </>
    );
}
