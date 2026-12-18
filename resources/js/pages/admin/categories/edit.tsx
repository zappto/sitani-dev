import { Form, Head, Link } from '@inertiajs/react';
import CategoryController from '@/actions/App/Http/Controllers/Admin/CategoryController';
import { CategoryFormFields } from '@/components/admin/category-form-fields';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { index } from '@/routes/admin/categories';
import type { Category } from '@/types';

type Props = {
    category: Category;
};

export default function EditCategory({ category }: Props) {
    return (
        <>
            <Head title={`Ubah Kategori ${category.name}`} />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-2xl min-w-0 space-y-5 sm:space-y-6">
                    <Heading
                        variant="small"
                        title="Ubah Kategori"
                        description="Perbarui nama, deskripsi, atau status kategori produk."
                    />

                    <Form
                        {...CategoryController.update.form(category)}
                        options={{ preserveScroll: true }}
                        className="space-y-5 sm:space-y-6"
                        data-test="category-form"
                    >
                        {({ processing, errors }) => (
                            <>
                                <CategoryFormFields
                                    mode="edit"
                                    status={category.status}
                                    defaultValues={{
                                        name: category.name,
                                        description: category.description,
                                    }}
                                    errors={errors}
                                />

                                <div className="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="h-12 w-full text-base font-semibold sm:h-11 sm:w-auto sm:text-[15px]"
                                        data-test="save-category-button"
                                    >
                                        {processing && <Spinner />}
                                        Perbarui Kategori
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

EditCategory.layout = {
    breadcrumbs: [
        {
            title: 'Kategori',
            href: index(),
        },
        {
            title: 'Ubah',
            href: index(),
        },
    ],
};
