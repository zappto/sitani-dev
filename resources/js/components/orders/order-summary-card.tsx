import type { InertiaLinkProps } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { formatRupiah } from '@/lib/currency';
import { formatOrderDateTime } from '@/lib/date';
import { OrderBadges } from '@/components/orders/order-badges';
import type { OrderItem, OrderSummary } from '@/types';

type Props = {
    order: OrderSummary;
    counterpartyLabel: string;
    detailHref: NonNullable<InertiaLinkProps['href']>;
};

function OrderItems({ items }: { items: OrderItem[] }): ReactElement {
    return (
        <ul className="space-y-1 text-sm text-muted-foreground">
            {items.map((item) => (
                <li
                    key={`${item.product_id ?? item.product_name}-${String(item.price)}-${String(item.quantity)}`}
                    className="break-words"
                >
                    {item.product_name} · {String(item.quantity)} {item.unit}
                </li>
            ))}
        </ul>
    );
}

export function OrderSummaryCard({
    order,
    counterpartyLabel,
    detailHref,
}: Props): ReactElement {
    const createdAt =
        order.created_at !== '' ? formatOrderDateTime(order.created_at) : '-';

    return (
        <article
            className="relative flex min-w-0 flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-sm transition-colors focus-within:border-primary-strong hover:border-primary-strong/50"
            data-test="order-card"
        >
            <OrderBadges
                status={order.status}
                statusLabel={order.status_label}
                paymentStatus={order.payment_status}
                paymentStatusLabel={order.payment_status_label}
            />

            <div className="min-w-0 space-y-1">
                <h2 className="text-base font-semibold break-words text-foreground">
                    <Link
                        href={detailHref}
                        className="flex min-h-11 w-full items-center after:absolute after:inset-0"
                        data-test="order-detail-link"
                    >
                        {order.order_number}
                    </Link>
                </h2>
                <p className="text-sm text-muted-foreground">{createdAt}</p>
                <p className="text-sm break-words text-muted-foreground">
                    {counterpartyLabel}:{' '}
                    <span className="font-medium text-foreground">
                        {order.counterparty_name ?? 'Belum tersedia'}
                    </span>
                </p>
            </div>

            <OrderItems items={order.items} />

            <p className="text-base font-semibold text-primary-strong">
                {formatRupiah(order.total_amount)}
            </p>
        </article>
    );
}
