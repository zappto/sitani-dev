import type { ReactElement, ReactNode } from 'react';
import {
    OrderBadges,
    OrderStatusBadge,
    PaymentStatusBadge,
} from '@/components/orders/order-badges';
import { formatRupiah } from '@/lib/currency';
import { formatOrderDateTime } from '@/lib/date';
import type {
    OrderDetail,
    OrderItem,
    OrderStatus,
    OrderStatusHistory,
    PaymentStatus,
} from '@/types';

function formatOptionalDateTime(isoDate: string | null): string | null {
    return isoDate === null ? null : formatOrderDateTime(isoDate);
}

export function OrderDetailHeader({
    order,
    title,
}: {
    order: {
        order_number: string;
        status: OrderStatus;
        status_label: string;
        payment_status: PaymentStatus;
        payment_status_label: string;
        created_at: string;
    };
    title: string;
}): ReactElement {
    const createdAt = formatOrderDateTime(order.created_at);

    return (
        <header className="space-y-2">
            <h1 className="text-xl font-semibold tracking-tight sm:text-2xl">
                {title}
            </h1>
            <p
                className="text-base font-semibold break-words text-foreground"
                data-test="order-detail-number"
            >
                {order.order_number}
            </p>
            <OrderBadges
                status={order.status}
                statusLabel={order.status_label}
                paymentStatus={order.payment_status}
                paymentStatusLabel={order.payment_status_label}
            />
            <p className="text-sm text-muted-foreground">Dibuat: {createdAt}</p>
        </header>
    );
}

export function OrderDetailContent({
    order,
    children,
}: {
    order: Pick<
        OrderDetail,
        | 'items'
        | 'total_amount'
        | 'payment_status'
        | 'payment_status_label'
        | 'notes'
        | 'histories'
    >;
    children: ReactNode;
}): ReactElement {
    return (
        <div className="space-y-5 sm:space-y-6">
            <div className="grid gap-5 lg:grid-cols-2">
                <OrderItemsAndTotal
                    items={order.items}
                    totalAmount={order.total_amount}
                />
                <div className="space-y-5">
                    <OrderPaymentInfo
                        paymentStatus={order.payment_status}
                        paymentStatusLabel={order.payment_status_label}
                    />
                    {children}
                    <OrderNotes notes={order.notes} />
                </div>
            </div>
            <OrderHistoryTimeline histories={order.histories} />
        </div>
    );
}

export function OrderItemsAndTotal({
    items,
    totalAmount,
}: {
    items: OrderItem[];
    totalAmount: number;
}): ReactElement {
    return (
        <section
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="order-items-heading"
        >
            <h2
                id="order-items-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Rincian Produk
            </h2>
            <ul className="space-y-3">
                {items.map((item) => (
                    <li
                        key={`${item.product_id ?? item.product_name}-${String(item.price)}-${String(item.quantity)}`}
                        className="min-w-0 space-y-1 border-b border-border pb-3 last:border-b-0 last:pb-0"
                        data-test="order-item"
                    >
                        <p className="font-medium break-words text-foreground">
                            {item.product_name}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {String(item.quantity)} {item.unit} ×{' '}
                            {formatRupiah(item.price)}
                        </p>
                        <p className="text-sm font-semibold text-primary-strong">
                            Subtotal: {formatRupiah(item.subtotal)}
                        </p>
                    </li>
                ))}
            </ul>
            <dl className="flex items-center justify-between gap-3 border-t border-border pt-3">
                <dt className="font-semibold text-foreground">Total pesanan</dt>
                <dd
                    className="text-lg font-semibold text-primary-strong"
                    data-test="order-detail-total"
                >
                    {formatRupiah(totalAmount)}
                </dd>
            </dl>
        </section>
    );
}

export function OrderNotes({
    notes,
}: {
    notes: string | null;
}): ReactElement | null {
    if (notes === null) {
        return null;
    }

    return (
        <section
            className="space-y-2 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="order-notes-heading"
            data-test="order-notes"
        >
            <h2
                id="order-notes-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Catatan Pesanan
            </h2>
            <p className="text-sm break-words whitespace-pre-line text-muted-foreground">
                {notes}
            </p>
        </section>
    );
}

export function OrderPaymentInfo({
    paymentStatus,
    paymentStatusLabel,
}: {
    paymentStatus: PaymentStatus;
    paymentStatusLabel: string;
}): ReactElement {
    return (
        <section
            className="space-y-2 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="order-payment-heading"
            data-test="order-payment-info"
        >
            <h2
                id="order-payment-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Informasi Pembayaran
            </h2>
            <PaymentStatusBadge
                status={paymentStatus}
                label={paymentStatusLabel}
            />
            <p className="text-sm text-muted-foreground">
                Pembayaran disepakati langsung dengan penjual di luar platform
                SITANI.
            </p>
        </section>
    );
}

export function OrderHistoryTimeline({
    histories,
}: {
    histories: OrderStatusHistory[];
}): ReactElement {
    return (
        <section
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="order-history-heading"
            data-test="order-history"
        >
            <h2
                id="order-history-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Riwayat Status
            </h2>
            <ol className="space-y-3">
                {histories.map((history) => {
                    const createdAt = formatOptionalDateTime(
                        history.created_at,
                    );

                    return (
                        <li
                            key={`${history.new_status}-${history.created_at}`}
                            className="min-w-0 space-y-1 border-l-2 border-primary-strong/40 pl-3"
                            data-test="order-history-item"
                        >
                            <div className="flex flex-wrap items-center gap-2">
                                <OrderStatusBadge
                                    status={history.new_status}
                                    label={history.new_status_label}
                                />
                                {createdAt !== null && (
                                    <span className="text-xs text-muted-foreground">
                                        {createdAt}
                                    </span>
                                )}
                            </div>
                            {history.changed_by_name !== null && (
                                <p className="text-sm text-muted-foreground">
                                    Oleh: {history.changed_by_name}
                                </p>
                            )}
                            {history.note !== null && (
                                <p className="text-sm break-words text-muted-foreground">
                                    {history.note}
                                </p>
                            )}
                        </li>
                    );
                })}
            </ol>
        </section>
    );
}
