import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { useId } from 'react';
import { OrderSummaryCard } from '@/components/orders/order-summary-card';
import type { OrderSummary } from '@/types';

type SectionAction = {
    href: NonNullable<InertiaLinkProps['href']>;
    label: string;
    testId: string;
};

type Props = {
    title: string;
    orders: OrderSummary[];
    counterpartyLabel: string;
    detailHref: (order: OrderSummary) => NonNullable<InertiaLinkProps['href']>;
    emptyMessage: string;
    emptyTestId: string;
    itemTestId: string;
    action: SectionAction;
};

export function RecentOrdersSection({
    title,
    orders,
    counterpartyLabel,
    detailHref,
    emptyMessage,
    emptyTestId,
    itemTestId,
    action,
}: Props): ReactElement {
    const headingId = useId();

    return (
        <section aria-labelledby={headingId} className="space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 id={headingId} className="text-base font-semibold">
                    {title}
                </h2>
                <Link
                    href={action.href}
                    data-test={action.testId}
                    className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                >
                    {action.label}
                </Link>
            </div>

            {orders.length === 0 ? (
                <p
                    className="rounded-lg border border-dashed border-border bg-muted px-4 py-6 text-center text-sm text-muted-foreground"
                    data-test={emptyTestId}
                >
                    {emptyMessage}
                </p>
            ) : (
                <ul className="grid gap-3 sm:grid-cols-2">
                    {orders.map((order) => (
                        <li
                            key={order.id}
                            className="min-w-0"
                            data-test={itemTestId}
                        >
                            <OrderSummaryCard
                                order={order}
                                counterpartyLabel={counterpartyLabel}
                                detailHref={detailHref(order)}
                            />
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
