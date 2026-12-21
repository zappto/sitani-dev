import { Head, Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { Button } from '@/components/ui/button';
import Heading from '@/components/heading';
import { AdminPagination } from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { AdminPageShell } from '@/components/admin/page-shell';
import { AdminEmptyState } from '@/components/admin/empty-state';
import { formatOrderDateTime } from '@/lib/date';
import admin from '@/routes/admin';
import type { AdminReport, AdminReportsPage, ReportStatus } from '@/types';

type Props = {
    reports: AdminReportsPage;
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

function ReportRow({ report }: { report: AdminReport }): ReactElement {
    const createdAt =
        report.created_at !== null
            ? formatOrderDateTime(report.created_at)
            : 'Tidak tersedia';

    return (
        <li
            className="flex min-w-0 flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between"
            data-test="admin-report-row"
        >
            <div className="min-w-0 space-y-2">
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="font-semibold break-words text-foreground">
                        {report.product_name}
                    </h2>
                    <StatusBadge
                        tone={reportTone(report.status)}
                        label={report.status_label}
                        testId="admin-report-status"
                    />
                </div>
                <p className="text-sm text-muted-foreground">
                    Alasan: {report.reason_label}
                </p>
                <p className="text-sm break-words text-muted-foreground">
                    Pelapor:{' '}
                    {report.reporter !== null
                        ? `${report.reporter.name} (${report.reporter.email})`
                        : 'Akun tidak tersedia'}
                </p>
                <p className="text-sm text-muted-foreground">
                    Dilaporkan: {createdAt}
                </p>
            </div>

            <Button
                variant="outline"
                asChild
                className="h-11 w-full shrink-0 sm:w-auto"
            >
                <Link
                    href={admin.reports.show(report.id)}
                    data-test="admin-report-detail-link"
                >
                    Lihat Laporan
                </Link>
            </Button>
        </li>
    );
}

export default function AdminReportsIndex({ reports }: Props): ReactElement {
    return (
        <>
            <Head title="Manajemen Laporan" />

            <AdminPageShell>
                <Heading
                    variant="small"
                    title="Manajemen Laporan"
                    description="Tinjau laporan produk dari pengguna dan catat hasil penanganannya."
                />

                {reports.data.length === 0 ? (
                    <AdminEmptyState
                        message="Belum ada laporan produk."
                        testId="admin-reports-empty"
                    />
                ) : (
                    <ul className="space-y-3">
                        {reports.data.map((report) => (
                            <ReportRow key={report.id} report={report} />
                        ))}
                    </ul>
                )}

                <AdminPagination
                    prevUrl={reports.links.prev}
                    nextUrl={reports.links.next}
                    label="Navigasi halaman laporan"
                />
            </AdminPageShell>
        </>
    );
}

AdminReportsIndex.layout = {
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
