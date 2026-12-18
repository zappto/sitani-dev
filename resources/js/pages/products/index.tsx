import { Form, Head, Link } from '@inertiajs/react';
import { CatalogProductCard } from '@/components/catalog/catalog-product-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/products';
import type { CatalogProductPage } from '@/types';

type Props = {
    q: string | null;
    products: CatalogProductPage;
};

function CatalogSearchForm({ q }: { q: string | null }) {
    return (
        <search aria-label="Pencarian produk">
            <Form
                action={index.url()}
                method="get"
                options={{ preserveScroll: true }}
                className="flex flex-col gap-3 sm:flex-row sm:items-end"
                data-test="catalog-search-form"
            >
                <div className="grid flex-1 gap-2">
                    <Label htmlFor="q">Cari produk</Label>
                    <Input
                        id="q"
                        name="q"
                        type="search"
                        defaultValue={q ?? ''}
                        maxLength={100}
                        placeholder="Contoh: beras, bayam, jagung"
                        autoComplete="off"
                        autoCorrect="off"
                        autoCapitalize="none"
                        spellCheck={false}
                        enterKeyHint="search"
                        className="h-12 w-full text-base sm:h-11"
                        data-test="catalog-search-input"
                    />
                </div>

                <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                    <Button
                        type="submit"
                        className="h-12 w-full font-semibold sm:h-11 sm:w-auto"
                        data-test="catalog-search-button"
                    >
                        Cari
                    </Button>
                    {q !== null && (
                        <Button
                            variant="outline"
                            asChild
                            className="h-12 w-full sm:h-11 sm:w-auto"
                        >
                            <Link
                                href={index()}
                                data-test="catalog-clear-search"
                            >
                                Hapus pencarian
                            </Link>
                        </Button>
                    )}
                </div>
            </Form>
        </search>
    );
}

function CatalogSummary({ q, total }: { q: string | null; total: number }) {
    if (q !== null) {
        return (
            <p className="text-sm text-muted-foreground" role="status">
                Hasil pencarian untuk{' '}
                <span className="font-medium text-foreground">"{q}"</span>:{' '}
                {String(total)} produk.
            </p>
        );
    }

    return (
        <p className="text-sm text-muted-foreground" role="status">
            {String(total)} produk aktif tersedia.
        </p>
    );
}

function EmptyCatalog({ q }: { q: string | null }) {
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

    return (
        <p
            className="rounded-lg border border-dashed border-border bg-muted px-4 py-8 text-center text-sm text-muted-foreground"
            data-test="catalog-empty-state"
        >
            Belum ada produk aktif yang tersedia.
        </p>
    );
}

function CatalogPagination({ products }: { products: CatalogProductPage }) {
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

export default function ProductsIndex({ q, products }: Props) {
    return (
        <>
            <Head title={q !== null ? `Cari "${q}"` : 'Katalog Produk'} />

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

                    <CatalogSearchForm q={q} />

                    <CatalogSummary q={q} total={products.meta.total} />

                    {products.data.length === 0 ? (
                        <EmptyCatalog q={q} />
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
