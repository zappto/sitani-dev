import { Head, Link } from '@inertiajs/react';
import CategoryController from '@/actions/App/Http/Controllers/Admin/CategoryController';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, edit } from '@/routes/admin/categories';
import type { Category, CategoryPage } from '@/types';

type Props = {
    categories: CategoryPage;
};

function CategoryItem({ category }: { category: Category }) {
    return (
        <li
            className="flex min-w-0 flex-col gap-3 rounded-xl border border-border bg-card p-3 shadow-sm sm:flex-row sm:items-start sm:justify-between sm:p-4"
            data-test="category-row"
        >
            <div className="min-w-0 space-y-1">
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="font-semibold text-foreground">
                        {category.name}
                    </h2>
                    <Badge
                        variant={
                            category.status === 'active'
                                ? 'default'
                                : 'secondary'
                        }
                        data-test="category-status"
                    >
                        {category.status === 'active' ? 'Aktif' : 'Nonaktif'}
                    </Badge>
                </div>
                <p className="text-sm break-words text-muted-foreground">
                    {category.description ?? 'Belum ada deskripsi.'}
                </p>
            </div>

            <Button
                variant="outline"
                asChild
                className="h-11 w-full shrink-0 sm:w-auto"
            >
                <Link href={edit(category)} data-test="edit-category-link">
                    Ubah
                </Link>
            </Button>
        </li>
    );
}

export default function CategoriesIndex({ categories }: Props) {
    const prevUrl = categories.links.prev;
    const nextUrl = categories.links.next;

    return (
        <>
            <Head title="Kategori Produk" />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-4xl min-w-0 space-y-5 sm:space-y-6">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <Heading
                            variant="small"
                            title="Kategori Produk"
                            description="Kelola kategori yang dapat dipilih Seller saat menambahkan produk."
                        />
                        <Button
                            asChild
                            className="h-12 w-full shrink-0 sm:h-11 sm:w-auto"
                        >
                            <Link href={create()} data-test="add-category-link">
                                Tambah Kategori
                            </Link>
                        </Button>
                    </div>

                    {categories.data.length === 0 ? (
                        <p
                            className="rounded-lg border border-dashed border-border bg-muted px-4 py-8 text-center text-sm text-muted-foreground"
                            data-test="empty-categories-state"
                        >
                            Belum ada kategori. Tambahkan kategori pertama.
                        </p>
                    ) : (
                        <ul className="space-y-3">
                            {categories.data.map((category) => (
                                <CategoryItem
                                    key={category.id}
                                    category={category}
                                />
                            ))}
                        </ul>
                    )}

                    {(prevUrl !== null || nextUrl !== null) && (
                        <nav
                            aria-label="Navigasi halaman kategori"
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
        </>
    );
}

CategoriesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Kategori',
            href: CategoryController.index.url(),
        },
    ],
};
