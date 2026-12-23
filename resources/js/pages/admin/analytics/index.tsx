import { Head, Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { AdminEmptyState } from '@/components/admin/empty-state';
import { AdminPageShell } from '@/components/admin/page-shell';
import { StatCard } from '@/components/dashboard/stat-card';
import Heading from '@/components/heading';
import { formatRupiah } from '@/lib/currency';
import admin from '@/routes/admin';
import type {
    AnalyticsDailyMetric,
    AnalyticsPeriod,
    AnalyticsSummary,
} from '@/types';

type Props = {
    period: AnalyticsPeriod;
    period_options: AnalyticsPeriod[];
    summary: AnalyticsSummary;
    metrics: AnalyticsDailyMetric[];
};

const PERIOD_LABELS: Record<AnalyticsPeriod, string> = {
    7: '7 hari',
    30: '30 hari',
    90: '90 hari',
};

const metricDateFormatter = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeZone: 'UTC',
});

function formatMetricDate(value: string): string {
    const date = new Date(`${value}T00:00:00Z`);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return metricDateFormatter.format(date);
}

function GmvCard({ gmv }: { gmv: number }): ReactElement {
    return (
        <div className="min-w-0 rounded-xl border border-border bg-card p-4 shadow-sm">
            <dt className="text-sm break-words text-muted-foreground">
                GMV selesai (periode)
            </dt>
            <dd
                className="mt-1 text-xl font-semibold tracking-tight break-words text-foreground sm:text-2xl"
                data-test="analytics-summary-gmv"
            >
                {formatRupiah(gmv)}
            </dd>
        </div>
    );
}

function PeriodNavigation({
    period,
    periodOptions,
}: {
    period: AnalyticsPeriod;
    periodOptions: AnalyticsPeriod[];
}): ReactElement {
    return (
        <nav
            aria-label="Pilih periode analitik"
            className="flex flex-wrap gap-2"
        >
            {periodOptions.map((option) => {
                const isActive = option === period;

                return (
                    <Link
                        key={option}
                        href={admin.analytics.index({
                            query: { period: option },
                        })}
                        aria-current={isActive ? 'page' : undefined}
                        data-test={`analytics-period-${String(option)}`}
                        className={`inline-flex min-h-11 min-w-20 items-center justify-center rounded-lg border px-4 text-sm font-semibold transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none ${
                            isActive
                                ? 'border-primary-strong bg-primary text-primary-foreground'
                                : 'border-border bg-card text-foreground hover:border-primary-strong'
                        }`}
                    >
                        {PERIOD_LABELS[option]}
                    </Link>
                );
            })}
        </nav>
    );
}

function PeriodSummary({
    summary,
}: {
    summary: AnalyticsSummary;
}): ReactElement {
    return (
        <div className="space-y-5">
            <section
                aria-labelledby="analytics-activity-heading"
                className="space-y-3"
            >
                <h2
                    id="analytics-activity-heading"
                    className="text-base font-semibold"
                >
                    Aktivitas Periode
                </h2>
                <dl className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    <GmvCard gmv={summary.gmv} />
                    <StatCard
                        label="Pesanan dibuat"
                        value={summary.orders_created}
                        testId="analytics-summary-orders-created"
                    />
                    <StatCard
                        label="Pesanan selesai"
                        value={summary.orders_completed}
                        testId="analytics-summary-orders-completed"
                    />
                    <StatCard
                        label="Pesanan dibatalkan"
                        value={summary.orders_cancelled}
                        testId="analytics-summary-orders-cancelled"
                    />
                    <StatCard
                        label="Pesanan ditolak"
                        value={summary.orders_rejected}
                        testId="analytics-summary-orders-rejected"
                    />
                    <StatCard
                        label="Pengguna baru"
                        value={summary.new_users}
                        testId="analytics-summary-new-users"
                    />
                    <StatCard
                        label="Produk baru"
                        value={summary.new_products}
                        testId="analytics-summary-new-products"
                    />
                </dl>
            </section>

            <section
                aria-labelledby="analytics-snapshot-heading"
                className="space-y-3"
            >
                <h2
                    id="analytics-snapshot-heading"
                    className="text-base font-semibold"
                >
                    Kondisi Saat Ini
                </h2>
                <dl className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    <StatCard
                        label="Produk aktif"
                        value={summary.active_products}
                        testId="analytics-summary-active-products"
                    />
                    <StatCard
                        label="Produk stok habis"
                        value={summary.out_of_stock_products}
                        testId="analytics-summary-out-of-stock-products"
                    />
                    <StatCard
                        label="Pesanan menunggu"
                        value={summary.pending_orders}
                        testId="analytics-summary-pending-orders"
                    />
                    <StatCard
                        label="Seller aktif"
                        value={summary.active_sellers}
                        testId="analytics-summary-active-sellers"
                    />
                    <StatCard
                        label="Laporan terbuka"
                        value={summary.open_reports}
                        testId="analytics-summary-open-reports"
                    />
                </dl>
            </section>
        </div>
    );
}

function MetricRow({ metric }: { metric: AnalyticsDailyMetric }): ReactElement {
    const rows: { label: string; value: string }[] = [
        { label: 'GMV selesai', value: formatRupiah(metric.gmv) },
        { label: 'Pesanan dibuat', value: String(metric.orders_created) },
        { label: 'Pesanan selesai', value: String(metric.orders_completed) },
        { label: 'Dibatalkan', value: String(metric.orders_cancelled) },
        { label: 'Ditolak', value: String(metric.orders_rejected) },
        { label: 'Pengguna baru', value: String(metric.new_users) },
        { label: 'Produk baru', value: String(metric.new_products) },
        { label: 'Produk aktif', value: String(metric.active_products) },
        { label: 'Stok habis', value: String(metric.out_of_stock_products) },
        { label: 'Pesanan menunggu', value: String(metric.pending_orders) },
        { label: 'Seller aktif', value: String(metric.active_sellers) },
        { label: 'Laporan terbuka', value: String(metric.open_reports) },
    ];

    return (
        <li
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm"
            data-test="analytics-metric-row"
        >
            <h3 className="font-semibold text-foreground">
                {formatMetricDate(metric.date)}
            </h3>
            <dl className="grid grid-cols-2 gap-x-3 gap-y-2 text-sm sm:grid-cols-3 lg:grid-cols-4">
                {rows.map((row) => (
                    <div key={row.label} className="min-w-0">
                        <dt className="break-words text-muted-foreground">
                            {row.label}
                        </dt>
                        <dd className="font-medium break-words text-foreground">
                            {row.value}
                        </dd>
                    </div>
                ))}
            </dl>
        </li>
    );
}

export default function AdminAnalyticsIndex({
    period,
    period_options,
    summary,
    metrics,
}: Props): ReactElement {
    return (
        <>
            <Head title="Analitik Platform" />

            <AdminPageShell>
                <Heading
                    variant="small"
                    title="Analitik Platform"
                    description="Pantau metrik agregat bisnis dan operasional SITANI tanpa mengumpulkan data pribadi."
                />

                <PeriodNavigation
                    period={period}
                    periodOptions={period_options}
                />

                <PeriodSummary summary={summary} />

                <p className="rounded-lg border border-border bg-muted px-4 py-3 text-sm text-muted-foreground">
                    Semua angka adalah agregat anonim tanpa data pribadi. Metrik
                    dihitung di luar permintaan pengguna dan disimpan maksimal
                    365 hari.
                </p>

                <section
                    aria-labelledby="analytics-daily-heading"
                    className="space-y-3"
                >
                    <h2
                        id="analytics-daily-heading"
                        className="text-base font-semibold"
                    >
                        Metrik Harian
                    </h2>

                    {metrics.length === 0 ? (
                        <AdminEmptyState
                            message="Belum ada metrik harian tersimpan untuk periode ini. Metrik akan tersedia setelah pipeline analytics:build-daily dijalankan."
                            testId="admin-analytics-empty"
                        />
                    ) : (
                        <ul className="space-y-3">
                            {metrics.map((metric) => (
                                <MetricRow key={metric.date} metric={metric} />
                            ))}
                        </ul>
                    )}
                </section>
            </AdminPageShell>
        </>
    );
}
