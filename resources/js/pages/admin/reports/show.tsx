import { Form, Head, Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import AdminReportController from '@/actions/App/Http/Controllers/Admin/ReportController';
import { ReportHandlingFields } from '@/components/admin/report-handling-fields';
import { AdminPageShell } from '@/components/admin/page-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatOrderDateTime } from '@/lib/date';
import admin from '@/routes/admin';
import type { AdminReport, ReportStatus } from '@/types';

type Props = {
    report: AdminReport;
};

type Tone = 'positive' | 'neutral' | 'muted';

function reportTone(status: ReportStatus): Tone {
    if (status === 'resolved') {
        return 'positive';
    }

    if (status === 'dismissed') {
        return 'muted';
    }

    return 'neutral';
}

function formatDate(value: string | null): string {
    return value !== null ? formatOrderDateTime(value) : 'Tidak tersedia';
}

function ReportProductSection({ report }: Props): ReactElement {
    return (
        <section
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="admin-report-product-heading"
        >
            <h2
                id="admin-report-product-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Produk Dilaporkan
            </h2>
            <p className="font-medium break-words text-foreground">
                {report.product_name}
            </p>
            {report.product === null ? (
                <p className="text-sm text-muted-foreground">
                    Data produk sudah tidak tersedia. Nama produk di atas adalah
                    salinan saat laporan dibuat.
                </p>
            ) : (
                <dl className="grid gap-2 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-muted-foreground">Nama saat ini</dt>
                        <dd className="break-words text-foreground">
                            {report.product.name}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Seller</dt>
                        <dd className="break-words text-foreground">
                            {report.product.seller_name}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Status produk</dt>
                        <dd>
                            <StatusBadge
                                tone={
                                    report.product.status === 'active'
                                        ? 'positive'
                                        : 'neutral'
                                }
                                label={report.product.status_label}
                                testId="admin-report-product-status"
                            />
                        </dd>
                    </div>
                </dl>
            )}
        </section>
    );
}

function ReportDetailSection({ report }: Props): ReactElement {
    return (
        <section
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="admin-report-detail-heading"
        >
            <h2
                id="admin-report-detail-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Isi Laporan
            </h2>
            <dl className="space-y-3 text-sm">
                <div>
                    <dt className="text-muted-foreground">Alasan</dt>
                    <dd className="font-medium text-foreground">
                        {report.reason_label}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Detail</dt>
                    <dd className="break-words whitespace-pre-line text-foreground">
                        {report.details ?? 'Tidak ada detail tambahan.'}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Pelapor</dt>
                    <dd className="break-all text-foreground">
                        {report.reporter !== null
                            ? `${report.reporter.name} (${report.reporter.email})`
                            : 'Akun pelapor tidak tersedia.'}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Waktu laporan</dt>
                    <dd className="text-foreground">
                        {formatDate(report.created_at)}
                    </dd>
                </div>
            </dl>
        </section>
    );
}

function ReportHandlingResult({ report }: Props): ReactElement | null {
    if (report.status === 'open') {
        return null;
    }

    return (
        <section
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="admin-report-result-heading"
        >
            <h2
                id="admin-report-result-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Hasil Penanganan
            </h2>
            <dl className="space-y-3 text-sm">
                <div>
                    <dt className="text-muted-foreground">Ditangani oleh</dt>
                    <dd className="text-foreground">
                        {report.handled_by?.name ?? 'Admin tidak tersedia'}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Waktu penanganan</dt>
                    <dd className="text-foreground">
                        {formatDate(report.handled_at)}
                    </dd>
                </div>
                <div>
                    <dt className="text-muted-foreground">Catatan</dt>
                    <dd
                        className="break-words whitespace-pre-line text-foreground"
                        data-test="admin-report-note-result"
                    >
                        {report.admin_note ?? 'Tidak ada catatan penanganan.'}
                    </dd>
                </div>
            </dl>
        </section>
    );
}

function ReportHandlingForm({ report }: Props): ReactElement {
    return (
        <section
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="admin-report-handling-heading"
        >
            <h2
                id="admin-report-handling-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Tangani Laporan
            </h2>
            <Form
                {...AdminReportController.update.form(report)}
                options={{ preserveScroll: true }}
                className="space-y-4"
                data-test="admin-report-handling-form"
            >
                {({ processing, errors }) => (
                    <>
                        <ReportHandlingFields errors={errors} />

                        <Button
                            type="submit"
                            disabled={processing}
                            className="h-12 w-full text-base font-semibold sm:h-11 sm:w-auto sm:text-[15px]"
                            data-test="submit-report-handling-button"
                        >
                            {processing && <Spinner />}
                            Simpan Penanganan
                        </Button>
                    </>
                )}
            </Form>
        </section>
    );
}

export default function AdminReportShow({ report }: Props): ReactElement {
    return (
        <>
            <Head title={`Laporan ${report.product_name}`} />

            <AdminPageShell>
                <Link
                    href={admin.reports.index()}
                    className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                >
                    Kembali ke daftar laporan
                </Link>

                <div
                    className="space-y-5 sm:space-y-6"
                    data-test="admin-report-detail"
                >
                    <header className="space-y-2">
                        <h1 className="text-xl font-semibold tracking-tight sm:text-2xl">
                            Detail Laporan
                        </h1>
                        <div className="flex flex-wrap items-center gap-2">
                            <p className="font-medium break-words text-foreground">
                                {report.product_name}
                            </p>
                            <StatusBadge
                                tone={reportTone(report.status)}
                                label={report.status_label}
                                testId="admin-report-status"
                            />
                        </div>
                    </header>

                    <ReportProductSection report={report} />
                    <ReportDetailSection report={report} />
                    <ReportHandlingResult report={report} />
                    {report.status === 'open' && (
                        <ReportHandlingForm report={report} />
                    )}
                </div>
            </AdminPageShell>
        </>
    );
}

AdminReportShow.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: admin.dashboard(),
        },
        {
            title: 'Laporan',
            href: admin.reports.index(),
        },
    ],
};
