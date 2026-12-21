import { Form, Head, Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import ReportController from '@/actions/App/Http/Controllers/ReportController';
import Heading from '@/components/heading';
import { ReportFormFields } from '@/components/reports/report-form-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { index as productsIndex, show as productShow } from '@/routes/products';
import type { ReportProduct, ReportReasonOption } from '@/types';

type Props = {
    product: ReportProduct;
    reason_options: ReportReasonOption[];
};

function ReportProductSummary({
    product,
}: {
    product: ReportProduct;
}): ReactElement {
    return (
        <section
            className="flex min-w-0 gap-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:gap-4 sm:p-5"
            aria-labelledby="report-product-heading"
        >
            {product.image_url !== null ? (
                <img
                    src={product.image_url}
                    alt={`Foto ${product.name}`}
                    width={96}
                    height={96}
                    loading="lazy"
                    className="size-24 shrink-0 rounded-lg border border-border object-cover"
                />
            ) : (
                <div
                    className="flex size-24 shrink-0 items-center justify-center rounded-lg border border-dashed border-border bg-muted text-center text-xs text-muted-foreground"
                    aria-label={`${product.name} belum memiliki foto`}
                >
                    Tanpa foto
                </div>
            )}
            <div className="min-w-0 flex-1 space-y-1">
                <p className="text-sm text-muted-foreground">
                    Produk yang dilaporkan
                </p>
                <h2
                    id="report-product-heading"
                    className="text-base font-semibold break-words text-foreground"
                    data-test="report-product-name"
                >
                    {product.name}
                </h2>
                {product.seller_name !== null && (
                    <p className="text-sm break-words text-muted-foreground">
                        Seller: {product.seller_name}
                    </p>
                )}
            </div>
        </section>
    );
}

export default function CreateReport({
    product,
    reason_options,
}: Props): ReactElement {
    return (
        <>
            <Head title={`Laporkan ${product.name}`} />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-2xl min-w-0 space-y-5 sm:space-y-6">
                    <Link
                        href={productShow(product.id)}
                        className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                        data-test="report-back-link"
                    >
                        Kembali ke detail produk
                    </Link>

                    <Heading
                        variant="small"
                        title="Laporkan Produk"
                        description="Sampaikan masalah produk kepada Admin SITANI. Laporan akan ditinjau sebelum tindakan diambil."
                    />

                    <ReportProductSummary product={product} />

                    <Form
                        {...ReportController.store.form(product.id)}
                        options={{ preserveScroll: true }}
                        className="space-y-5 rounded-xl border border-border bg-card p-4 shadow-sm sm:space-y-6 sm:p-5"
                        data-test="report-form"
                    >
                        {({ processing, errors }) => (
                            <>
                                <ReportFormFields
                                    reasonOptions={reason_options}
                                    errors={errors}
                                />

                                <div className="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="h-12 w-full text-base font-semibold sm:h-11 sm:w-auto sm:text-[15px]"
                                        data-test="submit-report-button"
                                    >
                                        {processing && <Spinner />}
                                        Kirim Laporan
                                    </Button>
                                    <Button
                                        variant="outline"
                                        asChild
                                        className="h-12 w-full sm:h-11 sm:w-auto"
                                    >
                                        <Link href={productShow(product.id)}>
                                            Batal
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

CreateReport.layout = {
    breadcrumbs: [
        {
            title: 'Katalog',
            href: productsIndex(),
        },
        {
            title: 'Laporkan Produk',
            href: productsIndex(),
        },
    ],
};
