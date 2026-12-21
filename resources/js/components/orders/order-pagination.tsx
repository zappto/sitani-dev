import { Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import type { OrderPage } from '@/types';

type Props = {
    orders: OrderPage;
    label: string;
};

export function OrderPagination({ orders, label }: Props): ReactElement | null {
    const prevUrl = orders.links.prev;
    const nextUrl = orders.links.next;

    if (prevUrl === null && nextUrl === null) {
        return null;
    }

    return (
        <nav
            aria-label={label}
            className="flex items-center justify-between gap-3 text-sm"
            data-test="orders-pagination"
        >
            {prevUrl !== null ? (
                <Link
                    href={prevUrl}
                    className="inline-flex min-h-11 items-center text-primary-strong underline underline-offset-4"
                    data-test="orders-pagination-prev"
                >
                    Sebelumnya
                </Link>
            ) : (
                <span />
            )}

            <span className="text-muted-foreground">
                Halaman {String(orders.meta.current_page)} dari{' '}
                {String(orders.meta.last_page)}
            </span>

            {nextUrl !== null ? (
                <Link
                    href={nextUrl}
                    className="inline-flex min-h-11 items-center text-primary-strong underline underline-offset-4"
                    data-test="orders-pagination-next"
                >
                    Berikutnya
                </Link>
            ) : (
                <span />
            )}
        </nav>
    );
}
