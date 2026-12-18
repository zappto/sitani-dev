import { Form, Head, Link } from '@inertiajs/react';
import ProductController from '@/actions/App/Http/Controllers/Seller/ProductController';
import Heading from '@/components/heading';
import { ProductFormFields } from '@/components/seller/product-form-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { index } from '@/routes/seller/products';
import type { CategoryOption } from '@/types';

type Props = {
    categories: CategoryOption[];
};

export default function CreateProduct({ categories }: Props) {
    return (
        <>
            <Head title="Tambah Produk" />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-2xl min-w-0 space-y-5 sm:space-y-6">
                    <Heading
                        variant="small"
                        title="Tambah Produk"
                        description="Lengkapi informasi produk. Produk aktif langsung tampil di katalog setelah disimpan."
                    />

                    <Form
                        {...ProductController.store.form()}
                        options={{ preserveScroll: true }}
                        className="space-y-5 sm:space-y-6"
                        data-test="product-form"
                    >
                        {({ processing, errors }) => (
                            <>
                                <ProductFormFields
                                    mode="create"
                                    categories={categories}
                                    defaultValues={{
                                        name: '',
                                        description: '',
                                        category_id: '',
                                        price: '',
                                        unit: '',
                                        stock: '',
                                        location: '',
                                        latitude: null,
                                        longitude: null,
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
                                        Simpan Produk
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

CreateProduct.layout = {
    breadcrumbs: [
        {
            title: 'Produk Saya',
            href: index(),
        },
        {
            title: 'Tambah',
            href: ProductController.create.url(),
        },
    ],
};
