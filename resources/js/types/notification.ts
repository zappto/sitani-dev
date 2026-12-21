import type { Paginated } from './admin';

export type NotificationKind = 'new_order' | 'order_status_changed' | 'unknown';

export type NotificationSummary = {
    id: string;
    kind: NotificationKind;
    title: string;
    message: string;
    url: string | null;
    read_at: string | null;
    created_at: string | null;
};

export type NotificationPage = Paginated<NotificationSummary>;
