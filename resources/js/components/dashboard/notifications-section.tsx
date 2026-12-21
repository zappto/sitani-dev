import { Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { useId } from 'react';
import { formatOrderDateTime } from '@/lib/date';
import { index as notificationsIndex } from '@/routes/notifications';
import type { NotificationSummary } from '@/types';

type Props = {
    notifications: NotificationSummary[];
    unreadCount: number;
};

export function DashboardNotificationsSection({
    notifications,
    unreadCount,
}: Props): ReactElement {
    const headingId = useId();

    return (
        <section aria-labelledby={headingId} className="space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 id={headingId} className="text-base font-semibold">
                    Notifikasi
                </h2>
                <Link
                    href={notificationsIndex()}
                    data-test="dashboard-notifications-link"
                    className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                >
                    Lihat semua notifikasi
                </Link>
            </div>

            <p className="text-sm text-muted-foreground">
                Belum dibaca:{' '}
                <span
                    className="font-semibold text-foreground"
                    data-test="dashboard-unread-count"
                >
                    {String(unreadCount)}
                </span>
            </p>

            {notifications.length === 0 ? (
                <p
                    className="rounded-lg border border-dashed border-border bg-muted px-4 py-6 text-center text-sm text-muted-foreground"
                    data-test="dashboard-notifications-empty"
                >
                    Belum ada notifikasi aktivitas.
                </p>
            ) : (
                <ul className="space-y-2">
                    {notifications.map((notification) => (
                        <li
                            key={notification.id}
                            className="min-w-0 rounded-xl border border-border bg-card p-4 shadow-sm"
                            data-test="dashboard-notification-item"
                        >
                            <p className="font-medium break-words text-foreground">
                                {notification.title}
                            </p>
                            <p className="mt-1 text-sm break-words text-muted-foreground">
                                {notification.message}
                            </p>
                            {notification.created_at !== null && (
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {formatOrderDateTime(
                                        notification.created_at,
                                    )}
                                </p>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
