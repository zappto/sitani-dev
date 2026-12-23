import { Head, Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { CatalogFilterForm } from '@/components/catalog/catalog-filter-form';
import { CatalogProductCard } from '@/components/catalog/catalog-product-card';
import { index } from '@/routes/products';
import type {
    CatalogFilters,
    CatalogProductPage,
    CategoryOption,
} from '@/types';

type Props = {
    q: string | null;
    filters: CatalogFilters;
    categories: CategoryOption[];
    products: CatalogProductPage;
    location_fallback: boolean;
};

function hasActiveFilters(q: string | null, filters: CatalogFilters): boolean {
    return (
        q !== null ||
        filters.category_id !== null ||
        filters.min_price !== null ||
        filters.max_price !== null ||
        filters.address !== null ||
        filters.latitude !== null ||
        filters.longitude !== null ||
        filters.radius_km !== null
    );
}

function CatalogSummary({
    q,
    total,
    hasFilters,
}: {
    q: string | null;
    total: number;
    hasFilters: boolean;
}): ReactElement {
    if (q !== null) {
        return (
            <p className="text-sm text-muted-foreground" role="status">
                Hasil pencarian untuk{' '}
                <span className="font-medium text-foreground">"{q}"</span>:{' '}
                {String(total)} produk.
            </p>
        );
    }

    if (hasFilters) {
        return (
            <p className="text-sm text-muted-foreground" role="status">
                {String(total)} produk sesuai filter yang dipilih.
            </p>
        );
    }

    return (
        <p className="text-sm text-muted-foreground" role="status">
            {String(total)} produk aktif tersedia.
        </p>
    );
}

function EmptyCatalog({
    q,
    hasFilters,
}: {
    q: string | null;
    hasFilters: boolean;
}): ReactElement {
    if (q !== null) {
        return (
            <div
                className="space-y-3 rounded-lg border border-dashed border-border bg-muted px-4 py-8 text-center"
                data-test="catalog-empty-state"
            >
                <p className="text-sm text-muted-foreground">
                    Tidak ada produk yang cocok dengan kata kunci "{q}".
                </p>
                <Link
                    href={index()}
                    className="text-sm font-medium text-primary-strong underline underline-offset-4"
                >
                    Lihat semua produk
                </Link>
            </div>
        );
    }

    if (hasFilters) {
        return (
            <div
                className="space-y-3 rounded-lg border border-dashed border-border bg-muted px-4 py-8 text-center"
                data-test="catalog-empty-state"
            >
                <p className="text-sm text-muted-foreground">
                    Tidak ada produk yang cocok dengan filter yang dipilih.
                </p>
                <Link
                    href={index()}
                    className="text-sm font-medium text-primary-strong underline underline-offset-4"
                >
                    Reset filter
                </Link>
            </div>
        );
    }

    return (
        <p
            className="rounded-lg border border-dashed border-border bg-muted px-4 py-8 text-center text-sm text-muted-foreground"
            data-test="catalog-empty-state"
        >
            Belum ada produk aktif yang tersedia.
        </p>
    );
}

function CatalogPagination({
    products,
}: {
    products: CatalogProductPage;
}): ReactElement | null {
    if (products.meta.last_page <= 1) {
        return null;
    }

    const prevUrl = products.links.prev;
    const nextUrl = products.links.next;

    return (
        <nav
            aria-label="Navigasi halaman katalog"
            className="flex items-center justify-between gap-3 text-sm"
            data-test="catalog-pagination"
        >
            {prevUrl !== null ? (
                <Link
                    href={prevUrl}
                    className="inline-flex h-11 items-center text-primary-strong underline underline-offset-4"
                    data-test="catalog-pagination-prev"
                >
                    Sebelumnya
                </Link>
            ) : (
                <span />
            )}

            <span className="text-muted-foreground">
                Halaman {String(products.meta.current_page)} dari{' '}
                {String(products.meta.last_page)}
            </span>

            {nextUrl !== null ? (
                <Link
                    href={nextUrl}
                    className="inline-flex h-11 items-center text-primary-strong underline underline-offset-4"
                    data-test="catalog-pagination-next"
                >
                    Berikutnya
                </Link>
            ) : (
                <span />
            )}
        </nav>
    );
}

export default function ProductsIndex({
    q,
    filters,
    categories,
    products,
    location_fallback,
}: Props): ReactElement {
    const hasFilters = hasActiveFilters(q, filters);

    return (
        <>
            <Head
                title={
                    q !== null
                        ? `Cari "${q}"`
                        : hasFilters
                          ? 'Filter Produk'
                          : 'Katalog Produk'
                }
            />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-5xl min-w-0 space-y-5 sm:space-y-6">
                    <header className="space-y-1">
                        <h1 className="text-xl font-semibold tracking-tight sm:text-2xl">
                            Katalog Produk
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Temukan hasil pertanian dari penjual SITANI di
                            berbagai wilayah.
                        </p>
                    </header>

                    <CatalogFilterForm
                        key={`${q ?? ''}-${JSON.stringify(filters)}`}
                        q={q}
                        filters={filters}
                        categories={categories}
                        hasFilters={hasFilters}
                    />

                    <CatalogSummary
                        q={q}
                        total={products.meta.total}
                        hasFilters={hasFilters}
                    />

                    {location_fallback && (
                        <p
                            role="status"
                            className="rounded-lg border border-border bg-muted px-4 py-3 text-sm text-muted-foreground"
                            data-test="catalog-location-fallback"
                        >
                            Tidak ada produk dalam radius yang dipilih.
                            Menampilkan produk dari wilayah lain berdasarkan
                            jarak terdekat.
                        </p>
                    )}

                    {products.data.length === 0 ? (
                        <EmptyCatalog q={q} hasFilters={hasFilters} />
                    ) : (
                        <ul className="grid gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-3">
                            {products.data.map((product, index) => (
                                <li key={product.id}>
                                    <CatalogProductCard
                                        product={product}
                                        isFirst={index === 0}
                                    />
                                </li>
                            ))}
                        </ul>
                    )}

                    <CatalogPagination products={products} />
                </div>
            </div>
        </>
    );
}
