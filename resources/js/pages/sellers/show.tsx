import { Head, Link } from '@inertiajs/react';
import { formatRupiah } from '@/lib/currency';
import type { SellerProduct, SellerProfile, SellerProductsPage } from '@/types';

type Props = {
    seller: SellerProfile;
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
                    className="mb-3 aspect-[4/3] w-full rounded-lg border border-border object-cover"
                />
            ) : (
                <div
                    className="mb-3 flex aspect-[4/3] w-full items-center justify-center rounded-lg border border-dashed border-border bg-muted text-sm text-muted-foreground"
                    aria-label={`${product.name} belum memiliki foto`}
                >
                    Belum ada foto
                </div>
            )}
            <h3 className="font-semibold break-words text-foreground">
                {product.name}
            </h3>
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
        </article>
    );
}

function SellerInformation({ seller }: { seller: SellerProfile }) {
    return (
        <section className="space-y-3 rounded-2xl border border-border bg-card p-4 shadow-sm sm:p-5">
            <h2 className="text-lg font-semibold tracking-tight">
                Informasi Seller
            </h2>
            {seller.description && (
                <p className="text-sm text-muted-foreground">
                    {seller.description}
                </p>
            )}
            <dl className="grid gap-2 text-sm sm:grid-cols-2">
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
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
        </section>
    );
}

export default function PublicSellerProfile({ seller, products }: Props) {
    return (
        <>
            <Head title={`Profil ${seller.seller_name}`} />

            <div className="px-4 py-6 sm:px-6">
                <div className="max-w-5xl space-y-6">
                    <header className="space-y-1">
                        <h1 className="text-2xl font-semibold tracking-tight">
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
