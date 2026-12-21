import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { OrderFilterForm } from '@/components/orders/order-filter-form';
import { OrderPagination } from '@/components/orders/order-pagination';
import { OrderSummaryCard } from '@/components/orders/order-summary-card';
import type {
    OrderFilters,
    OrderPage,
    OrderStatusOption,
    OrderSummary,
} from '@/types';

type EmptyAction = {
    href: NonNullable<InertiaLinkProps['href']>;
    label: string;
};

type Props = {
    orders: OrderPage;
    filters: OrderFilters;
    statusOptions: OrderStatusOption[];
    actionUrl: string;
    resetUrl: string;
    counterpartyLabel: string;
    emptyMessage: string;
    emptyAction?: EmptyAction;
    paginationLabel: string;
    detailHref: (order: OrderSummary) => NonNullable<InertiaLinkProps['href']>;
};

function selectedStatusLabel(
    status: OrderFilters['status'],
    options: OrderStatusOption[],
): string | null {
    if (status === null) {
        return null;
    }

    return options.find((option) => option.value === status)?.label ?? status;
}

export function OrderList({
    orders,
    filters,
    statusOptions,
    actionUrl,
    resetUrl,
    counterpartyLabel,
    emptyMessage,
    emptyAction,
    paginationLabel,
    detailHref,
}: Props): ReactElement {
    const selectedLabel = selectedStatusLabel(filters.status, statusOptions);
    const total = orders.meta.total;
    const summary =
        selectedLabel !== null
            ? `${String(total)} pesanan dengan status "${selectedLabel}".`
            : `${String(total)} pesanan ditemukan.`;

    return (
        <div className="space-y-5 sm:space-y-6">
            <OrderFilterForm
                key={filters.status ?? 'all'}
                status={filters.status}
                options={statusOptions}
                actionUrl={actionUrl}
                resetUrl={resetUrl}
            />

            <p className="text-sm text-muted-foreground" role="status">
                {summary}
            </p>

            {orders.data.length === 0 ? (
                <div
                    className="space-y-3 rounded-lg border border-dashed border-border bg-muted px-4 py-8 text-center"
                    data-test="orders-empty-state"
                >
                    <p className="text-sm text-muted-foreground">
                        {selectedLabel !== null
                            ? `Tidak ada pesanan dengan status "${selectedLabel}".`
                            : emptyMessage}
                    </p>
                    {selectedLabel !== null ? (
                        <Link
                            href={resetUrl}
                            className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                        >
                            Reset filter
                        </Link>
                    ) : (
                        emptyAction !== undefined && (
                            <Link
                                href={emptyAction.href}
                                className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                            >
                                {emptyAction.label}
                            </Link>
                        )
                    )}
                </div>
            ) : (
                <ul className="grid gap-3 sm:grid-cols-2">
                    {orders.data.map((order) => (
                        <li key={order.id} className="min-w-0">
                            <OrderSummaryCard
                                order={order}
                                counterpartyLabel={counterpartyLabel}
                                detailHref={detailHref(order)}
                            />
                        </li>
                    ))}
                </ul>
            )}

            <OrderPagination orders={orders} label={paginationLabel} />
        </div>
    );
}
