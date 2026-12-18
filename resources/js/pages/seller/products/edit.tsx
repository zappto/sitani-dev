import { Form, Head, Link } from '@inertiajs/react';
import ProductController from '@/actions/App/Http/Controllers/Seller/ProductController';
import Heading from '@/components/heading';
import { ProductFormFields } from '@/components/seller/product-form-fields';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { index } from '@/routes/seller/products';
import type { CategoryOption, ManagedProduct } from '@/types';

type Props = {
    product: ManagedProduct;
    categories: CategoryOption[];
};

export default function EditProduct({ product, categories }: Props) {
    const isInactive = product.status === 'inactive';

    return (
        <>
            <Head title={`Ubah Produk ${product.name}`} />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-2xl min-w-0 space-y-5 sm:space-y-6">
                    <div className="flex flex-wrap items-center gap-3">
                        <Heading
                            variant="small"
                            title="Ubah Produk"
                            description="Perbarui informasi, harga, stok, foto, atau lokasi produk."
                        />
                        <Badge
                            variant={isInactive ? 'secondary' : 'default'}
                            data-test="product-status"
                        >
                            {isInactive ? 'Nonaktif' : 'Aktif'}
                        </Badge>
                    </div>

                    {isInactive && (
                        <p
                            role="status"
                            className="rounded-lg border border-border bg-muted px-4 py-3 text-sm text-foreground"
                        >
                            Produk ini sedang nonaktif dan tidak tampil di
                            katalog publik.
                        </p>
                    )}

                    <Form
                        {...ProductController.update.form(product)}
                        options={{ preserveScroll: true }}
                        className="space-y-5 sm:space-y-6"
                        data-test="product-form"
                    >
                        {({ processing, errors }) => (
                            <>
                                <ProductFormFields
                                    mode="edit"
                                    imageUrl={product.image_url}
                                    categories={categories}
                                    defaultValues={{
                                        name: product.name,
                                        description: product.description ?? '',
                                        category_id: product.category_id ?? '',
                                        price: String(product.price),
                                        unit: product.unit,
                                        stock: String(product.stock),
                                        location: product.location,
                                        latitude: product.latitude,
                                        longitude: product.longitude,
                                    }}
                                    errors={errors}
                                />

                                <div className="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="h-12 w-full text-base font-semibold sm:h-11 sm:w-auto sm:text-[15px]"
                                        data-test="save-product-button"
                                    >
                                        {processing && <Spinner />}
                                        Perbarui Produk
                                    </Button>
                                    <Button
                                        variant="outline"
                                        asChild
                                        className="h-12 w-full sm:h-11 sm:w-auto"
                                    >
                                        <Link href={index()}>
                                            Kembali ke daftar
                                        </Link>
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </div>
            </div>
        </>
    );
}

EditProduct.layout = {
    breadcrumbs: [
        {
            title: 'Produk Saya',
            href: index(),
        },
        {
            title: 'Ubah',
            href: index(),
        },
    ],
};
