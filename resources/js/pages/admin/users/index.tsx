import { Head, Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { AdminEmptyState } from '@/components/admin/empty-state';
import { AdminPageShell } from '@/components/admin/page-shell';
import { AdminPagination } from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatOrderDateTime } from '@/lib/date';
import admin from '@/routes/admin';
import type { AdminUserSummary, AdminUsersPage } from '@/types';

type Props = {
    users: AdminUsersPage;
};

function UserRow({ user }: { user: AdminUserSummary }): ReactElement {
    const registeredAt =
        user.created_at !== null
            ? formatOrderDateTime(user.created_at)
            : 'Tidak tersedia';

    return (
        <li
            className="flex min-w-0 flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between"
            data-test="admin-user-row"
        >
            <div className="min-w-0 space-y-2">
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="font-semibold break-words text-foreground">
                        {user.name}
                    </h2>
                    <Badge variant="outline">{user.role_label}</Badge>
                    <StatusBadge
                        tone={
                            user.status === 'active' ? 'positive' : 'negative'
                        }
                        label={user.status_label}
                        testId="admin-user-status"
                    />
                </div>
                <p className="text-sm break-all text-muted-foreground">
                    {user.email}
                </p>
                <p className="text-sm text-muted-foreground">
                    Terdaftar: {registeredAt}
                </p>
            </div>

            <Button
                variant="outline"
                asChild
                className="h-11 w-full shrink-0 sm:w-auto"
            >
                <Link
                    href={admin.users.show(user.id)}
                    data-test="admin-user-detail-link"
                >
                    Lihat Detail
                </Link>
            </Button>
        </li>
    );
}

export default function AdminUsersIndex({ users }: Props): ReactElement {
    return (
        <>
            <Head title="Manajemen Pengguna" />

            <AdminPageShell>
                <Heading
                    variant="small"
                    title="Manajemen Pengguna"
                    description="Lihat akun terdaftar dan kelola status aktifnya."
                />

                {users.data.length === 0 ? (
                    <AdminEmptyState
                        message="Belum ada pengguna terdaftar."
                        testId="admin-users-empty"
                    />
                ) : (
                    <ul className="space-y-3">
                        {users.data.map((user) => (
                            <UserRow key={user.id} user={user} />
                        ))}
                    </ul>
                )}

                <AdminPagination
                    prevUrl={users.links.prev}
                    nextUrl={users.links.next}
                    label="Navigasi halaman pengguna"
                />
            </AdminPageShell>
        </>
    );
}

AdminUsersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: admin.dashboard(),
        },
        {
            title: 'Pengguna',
            href: admin.users.index(),
        },
    ],
};
