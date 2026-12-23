import { Head } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { useId } from 'react';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/currency';
import { formatReportDate } from '@/lib/date';
import { index as sellerReportsIndex } from '@/routes/seller/reports';
import type {
    ReportPeriodOption,
    SalesPeriodValue,
    SellerReportProps,
    TopSellingProduct,
} from '@/types';

type PeriodFilterProps = {
    period: SalesPeriodValue;
    options: ReportPeriodOption[];
};

function PeriodFilter({ period, options }: PeriodFilterProps): ReactElement {
    return (
        <search aria-label="Filter periode laporan">
            <form
                method="get"
                action={sellerReportsIndex.url()}
                className="flex flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:flex-row sm:flex-wrap sm:items-end sm:p-5"
                data-test="report-period-form"
            >
                <fieldset className="min-w-0 flex-1 space-y-2">
                    <legend className="text-sm font-medium text-foreground">
                        Periode laporan
                    </legend>
                    <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                        {options.map((option) => (
                            <label
                                key={option.value}
                                className="flex min-h-11 cursor-pointer items-center gap-2 rounded-md border border-input px-3 text-sm text-foreground"
                                data-test={`report-period-label-${option.value}`}
                            >
                                <input
                                    type="radio"
                                    name="period"
                                    value={option.value}
                                    defaultChecked={option.value === period}
                                    className="size-4 accent-primary"
                                    data-test={`report-period-${option.value}`}
                                />
                                <span>{option.label}</span>
                            </label>
                        ))}
                    </div>
                </fieldset>

                <Button
                    type="submit"
                    variant="outline"
                    className="h-12 w-full font-semibold sm:h-11 sm:w-auto"
                    data-test="report-period-submit"
                >
                    Terapkan periode
                </Button>
            </form>
        </search>
    );
}

function ReportStatCard({
    label,
    value,
    testId,
}: {
    label: string;
    value: string;
    testId: string;
}): ReactElement {
    return (
        <div className="min-w-0 rounded-xl border border-border bg-card p-4 shadow-sm">
            <dt className="text-sm break-words text-muted-foreground">
                {label}
            </dt>
            <dd
                className="mt-1 text-2xl font-semibold tracking-tight break-words text-foreground"
                data-test={testId}
            >
                {value}
            </dd>
        </div>
    );
}

function TopProductsTable({
    products,
}: {
    products: TopSellingProduct[];
}): ReactElement {
    if (products.length === 0) {
        return (
            <p
                className="rounded-lg border border-dashed border-border bg-muted px-4 py-6 text-center text-sm text-muted-foreground"
                data-test="report-top-products-empty"
            >
                Belum ada produk terjual pada periode ini.
            </p>
        );
    }

    return (
        <div
            role="region"
            aria-label="Produk terlaris pada periode terpilih"
            tabIndex={0}
            className="overflow-x-auto rounded-xl border border-border bg-card shadow-sm"
        >
            <table
                className="w-full text-sm"
                data-test="report-top-products-table"
            >
                <caption className="sr-only">
                    Produk terlaris pada periode terpilih
                </caption>
                <thead>
                    <tr className="bg-muted">
                        <th
                            scope="col"
                            className="px-4 py-3 text-left font-semibold text-foreground"
                        >
                            Produk
                        </th>
                        <th
                            scope="col"
                            className="px-4 py-3 text-right font-semibold text-foreground"
                        >
                            Terjual
                        </th>
                        <th
                            scope="col"
                            className="px-4 py-3 text-right font-semibold text-foreground"
                        >
                            Omzet
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {products.map((product) => (
                        <tr
                            key={`${product.product_id ?? 'deleted'}-${product.product_name}-${product.unit}`}
                            className="border-t border-border"
                            data-test="report-top-product-row"
                        >
                            <th
                                scope="row"
                                className="px-4 py-3 text-left font-medium break-words text-foreground"
                                data-test="report-top-product-name"
                            >
                                {product.product_name}
                                <span className="block text-xs font-normal text-muted-foreground">
                                    per {product.unit}
                                </span>
                            </th>
                            <td
                                className="px-4 py-3 text-right whitespace-nowrap text-foreground"
                                data-test="report-top-product-quantity"
                            >
                                {String(product.quantity_sold)} {product.unit}
                            </td>
                            <td
                                className="px-4 py-3 text-right whitespace-nowrap text-foreground"
                                data-test="report-top-product-revenue"
                            >
                                {formatRupiah(product.revenue)}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export default function SellerReportsIndex({
    period,
    period_options,
    range,
    summary,
    top_products,
}: SellerReportProps): ReactElement {
    const summaryHeadingId = useId();
    const topProductsHeadingId = useId();

    return (
        <>
            <Head title="Laporan Penjualan" />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-4xl min-w-0 space-y-5 sm:space-y-6">
                    <header className="space-y-1">
                        <h1 className="text-xl font-semibold tracking-tight sm:text-2xl">
                            Laporan Penjualan
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Ringkasan omzet, pesanan, dan produk terlaris dari
                            pesanan yang selesai.
                        </p>
                    </header>

                    <PeriodFilter period={period} options={period_options} />

                    <p
                        className="text-sm text-muted-foreground"
                        data-test="report-range"
                    >
                        Periode: {formatReportDate(range.from)} sampai{' '}
                        {formatReportDate(range.to)}
                    </p>

                    <section
                        aria-labelledby={summaryHeadingId}
                        className="space-y-3"
                    >
                        <h2
                            id={summaryHeadingId}
                            className="text-base font-semibold"
                        >
                            Ringkasan Penjualan
                        </h2>
                        <dl className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <ReportStatCard
                                label="Omzet"
                                value={formatRupiah(summary.revenue)}
                                testId="report-revenue"
                            />
                            <ReportStatCard
                                label="Total pesanan"
                                value={String(summary.total_orders)}
                                testId="report-total-orders"
                            />
                            <ReportStatCard
                                label="Pesanan selesai"
                                value={String(summary.completed_orders)}
                                testId="report-completed-orders"
                            />
                        </dl>
                    </section>

                    <section
                        aria-labelledby={topProductsHeadingId}
                        className="space-y-3"
                    >
                        <h2
                            id={topProductsHeadingId}
                            className="text-base font-semibold"
                        >
                            Produk Terlaris
                        </h2>
                        <TopProductsTable products={top_products} />
                    </section>
                </div>
            </div>
        </>
    );
}

SellerReportsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Laporan Penjualan',
            href: sellerReportsIndex(),
        },
    ],
};
