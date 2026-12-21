import { Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatOrderDateTime } from '@/lib/date';
import type { NotificationPage, NotificationSummary } from '@/types';

type ItemProps = {
    notification: NotificationSummary;
    isProcessing: boolean;
    isDisabled: boolean;
    onMarkRead: (id: string) => void;
};

type ListProps = {
    notifications: NotificationPage;
    unreadCount: number;
    isMarkingAll: boolean;
    markingId: string | null;
    onMarkAllRead: () => void;
    onMarkRead: (id: string) => void;
};

function NotificationItem({
    notification,
    isProcessing,
    isDisabled,
    onMarkRead,
}: ItemProps): ReactElement {
    const isUnread = notification.read_at === null;

    return (
        <li
            className="min-w-0 space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm"
            data-test="notification-item"
        >
            <div className="flex flex-wrap items-center gap-2">
                <h2
                    className="font-semibold break-words text-foreground"
                    data-test="notification-title"
                >
                    {notification.title}
                </h2>
                <Badge
                    variant={isUnread ? 'default' : 'secondary'}
                    data-test="notification-status"
                >
                    {isUnread ? 'Belum dibaca' : 'Sudah dibaca'}
                </Badge>
            </div>

            <p
                className="text-sm break-words text-muted-foreground"
                data-test="notification-message"
            >
                {notification.message}
            </p>

            {notification.created_at !== null && (
                <p className="text-xs text-muted-foreground">
                    {formatOrderDateTime(notification.created_at)}
                </p>
            )}

            <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                {notification.url !== null && (
                    <Link
                        href={notification.url}
                        data-test="notification-link"
                        className="inline-flex min-h-11 items-center justify-center rounded-md border border-input px-4 text-sm font-medium text-foreground underline underline-offset-4"
                    >
                        Lihat pesanan
                    </Link>
                )}
                {isUnread && (
                    <Button
                        type="button"
                        variant="outline"
                        disabled={isDisabled}
                        className="h-11 w-full sm:w-auto"
                        onClick={() => {
                            onMarkRead(notification.id);
                        }}
                        data-test="notification-read-button"
                    >
                        {isProcessing && <Spinner />}
                        Tandai dibaca
                    </Button>
                )}
            </div>
        </li>
    );
}

export function NotificationList({
    notifications,
    unreadCount,
    isMarkingAll,
    markingId,
    onMarkAllRead,
    onMarkRead,
}: ListProps): ReactElement {
    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-muted-foreground">
                    Belum dibaca:{' '}
                    <span
                        className="font-semibold text-foreground"
                        data-test="notifications-unread-count"
                    >
                        {String(unreadCount)}
                    </span>
                </p>
                {unreadCount > 0 && (
                    <Button
                        type="button"
                        variant="outline"
                        disabled={isMarkingAll || markingId !== null}
                        className="h-11 w-full sm:w-auto"
                        onClick={onMarkAllRead}
                        data-test="notifications-mark-all-read-button"
                    >
                        {isMarkingAll && <Spinner />}
                        Tandai semua dibaca
                    </Button>
                )}
            </div>

            {notifications.data.length === 0 ? (
                <p
                    className="rounded-lg border border-dashed border-border bg-muted px-4 py-8 text-center text-sm text-muted-foreground"
                    data-test="notifications-empty"
                >
                    Belum ada notifikasi aktivitas.
                </p>
            ) : (
                <ul className="space-y-3">
                    {notifications.data.map((notification) => (
                        <NotificationItem
                            key={notification.id}
                            notification={notification}
                            isProcessing={markingId === notification.id}
                            isDisabled={isMarkingAll || markingId !== null}
                            onMarkRead={onMarkRead}
                        />
                    ))}
                </ul>
            )}
        </div>
    );
}
