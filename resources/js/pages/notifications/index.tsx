import { Head, router } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { useState } from 'react';
import { AdminPagination } from '@/components/admin/pagination';
import { NotificationList } from '@/components/notifications/notification-list';
import {
    index as notificationsIndex,
    read,
    readAll,
} from '@/routes/notifications';
import type { NotificationPage } from '@/types';

type Props = {
    notifications: NotificationPage;
    unread_count: number;
};

export default function NotificationsIndex({
    notifications,
    unread_count,
}: Props): ReactElement {
    const [isMarkingAll, setIsMarkingAll] = useState(false);
    const [markingId, setMarkingId] = useState<string | null>(null);

    function handleMarkAllRead(): void {
        router.post(
            readAll.url(),
            {},
            {
                preserveScroll: true,
                onStart: () => {
                    setIsMarkingAll(true);
                },
                onFinish: () => {
                    setIsMarkingAll(false);
                },
            },
        );
    }

    function handleMarkRead(id: string): void {
        router.patch(
            read.url(id),
            {},
            {
                preserveScroll: true,
                onStart: () => {
                    setMarkingId(id);
                },
                onFinish: () => {
                    setMarkingId(null);
                },
            },
        );
    }

    return (
        <>
            <Head title="Notifikasi" />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div
                    className="mx-auto max-w-3xl min-w-0 space-y-5 sm:space-y-6"
                    data-test="notifications-page"
                >
                    <header className="space-y-1">
                        <h1 className="text-xl font-semibold tracking-tight sm:text-2xl">
                            Notifikasi
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Pantau pesanan baru dan perubahan status pesanan
                            Anda.
                        </p>
                    </header>

                    <NotificationList
                        notifications={notifications}
                        unreadCount={unread_count}
                        isMarkingAll={isMarkingAll}
                        markingId={markingId}
                        onMarkAllRead={handleMarkAllRead}
                        onMarkRead={handleMarkRead}
                    />

                    <AdminPagination
                        prevUrl={notifications.links.prev}
                        nextUrl={notifications.links.next}
                        label="Navigasi halaman notifikasi"
                    />
                </div>
            </div>
        </>
    );
}

NotificationsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Notifikasi',
            href: notificationsIndex(),
        },
    ],
};
