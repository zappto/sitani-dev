import { Head, Link, usePage } from '@inertiajs/react';
import { RatingSummary } from '@/components/reviews/rating-summary';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/currency';
import { login } from '@/routes';
import type {
    PublicSellerProfile,
    SellerProduct,
    SellerProductsPage,
} from '@/types';

type Props = {
    seller: PublicSellerProfile;
    products: SellerProductsPage;
};

function ProductItem({ product }: { product: SellerProduct }) {
    return (
        <article className="min-w-0 rounded-xl border border-border bg-card p-3 shadow-sm sm:p-4">
            {product.image_url !== null ? (
                <img
                    src={product.image_url}
                    alt={`Foto ${product.name}`}
                    width={640}
                    height={480}
                    loading="lazy"
                    className="mb-3 h-36 w-full rounded-lg border border-border object-cover sm:mb-4 sm:h-40"
                />
            ) : (
                <div
                    className="mb-3 flex h-36 w-full items-center justify-center rounded-lg border border-dashed border-border bg-muted text-sm text-muted-foreground sm:mb-4 sm:h-40"
                    aria-label={`${product.name} belum memiliki foto`}
                >
                    Belum ada foto
                </div>
            )}
            <h3 className="font-semibold text-foreground">{product.name}</h3>
            <p className="mt-1 text-base font-semibold text-primary-strong">
                {formatRupiah(product.price)}
                <span className="text-sm font-normal text-muted-foreground">
                    {' '}
                    / {product.unit}
                </span>
            </p>
            <p className="mt-2 text-sm text-muted-foreground">
                {product.stock > 0
                    ? `Stok ${String(product.stock)} ${product.unit}`
                    : 'Stok habis'}
            </p>
            <div className="mt-2">
                <RatingSummary
                    average={product.rating_average}
                    count={product.rating_count}
                    testId="seller-product-rating"
                    label={`Rating ${product.name}`}
                    size="compact"
                />
            </div>
        </article>
    );
}

function SellerContactAction({ seller }: { seller: PublicSellerProfile }) {
    const { auth } = usePage().props;
    const whatsappUrl = seller.whatsapp_url;

    if (whatsappUrl === null) {
        return (
            <p
                className="text-sm text-muted-foreground"
                data-test="seller-contact-unavailable"
            >
                Kontak penjual belum tersedia.
            </p>
        );
    }

    if (auth.user === null) {
        return (
            <Button
                variant="outline"
                asChild
                className="h-12 w-full text-sm font-semibold sm:h-11 sm:w-auto sm:px-4"
            >
                <Link href={login()} data-test="seller-whatsapp-contact-link">
                    Hubungi Penjual
                </Link>
            </Button>
        );
    }

    return (
        <Button
            variant="outline"
            asChild
            className="h-12 w-full text-sm font-semibold sm:h-11 sm:w-auto sm:px-4"
        >
            <a
                href={whatsappUrl}
                target="_blank"
                rel="noopener noreferrer"
                data-test="seller-whatsapp-contact-link"
            >
                Hubungi Penjual
            </a>
        </Button>
    );
}

function SellerInformation({ seller }: { seller: PublicSellerProfile }) {
    return (
        <section className="min-w-0 space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5">
            <h2 className="text-lg font-semibold tracking-tight">
                Informasi Seller
            </h2>
            <RatingSummary
                average={seller.rating_average}
                count={seller.rating_count}
                testId="seller-rating-summary"
                label="Rating Seller"
            />
            {seller.description && (
                <p className="text-sm text-muted-foreground">
                    {seller.description}
                </p>
            )}
            <dl className="grid min-w-0 gap-2 text-sm sm:grid-cols-2">
                <div>
                    <dt className="text-muted-foreground">Kontak</dt>
                    <dd
                        className="font-medium text-foreground"
                        data-test="seller-public-contact"
                    >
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
            <SellerContactAction seller={seller} />
        </section>
    );
}

function ProductsSection({ products }: { products: SellerProductsPage }) {
    const prevUrl = products.links.prev;
    const nextUrl = products.links.next;

    return (
        <section className="space-y-4">
            <div>
                <h2 className="text-lg font-semibold tracking-tight">
                    Produk Aktif
                </h2>
                <p className="text-sm text-muted-foreground">
                    {products.meta.total} produk aktif
                </p>
            </div>

            {products.data.length === 0 ? (
                <p className="rounded-lg border border-dashed border-border bg-muted px-4 py-8 text-center text-sm text-muted-foreground">
                    Belum ada produk aktif.
                </p>
            ) : (
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    {products.data.map((product) => (
                        <ProductItem key={product.id} product={product} />
                    ))}
                </div>
            )}

            {(prevUrl !== null || nextUrl !== null) && (
                <nav
                    aria-label="Navigasi halaman produk"
                    className="flex items-center justify-between text-sm"
                >
                    {prevUrl !== null ? (
                        <Link
                            href={prevUrl}
                            className="text-primary-strong underline underline-offset-4"
                        >
                            Sebelumnya
                        </Link>
                    ) : (
                        <span />
                    )}
                    {nextUrl !== null && (
                        <Link
                            href={nextUrl}
                            className="text-primary-strong underline underline-offset-4"
                        >
                            Berikutnya
                        </Link>
                    )}
                </nav>
            )}
        </section>
    );
}

export default function PublicSellerProfile({ seller, products }: Props) {
    return (
        <>
            <Head title={`Profil ${seller.seller_name}`} />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-5xl min-w-0 space-y-5 sm:space-y-6">
                    <header className="space-y-1">
                        <h1 className="text-xl font-semibold tracking-tight break-words sm:text-2xl">
                            {seller.seller_name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Profil Seller SITANI
                        </p>
                    </header>

                    <SellerInformation seller={seller} />
                    <ProductsSection products={products} />
                </div>
            </div>
        </>
    );
}
