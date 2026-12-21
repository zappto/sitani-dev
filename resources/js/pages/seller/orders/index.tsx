import { Head } from '@inertiajs/react';
import { OrderList } from '@/components/orders/order-list';
import {
    index as sellerOrdersIndex,
    show as sellerOrderShow,
} from '@/routes/seller/orders';
import type { OrderFilters, OrderPage, OrderStatusOption } from '@/types';

type Props = {
    orders: OrderPage;
    filters: OrderFilters;
    status_options: OrderStatusOption[];
};

export default function SellerOrdersIndex({
    orders,
    filters,
    status_options,
}: Props) {
    return (
        <>
            <Head title="Pesanan Masuk" />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-4xl min-w-0 space-y-5 sm:space-y-6">
                    <header className="space-y-1">
                        <h1 className="text-xl font-semibold tracking-tight sm:text-2xl">
                            Pesanan Masuk
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Kelola pesanan untuk produk yang Anda tawarkan.
                        </p>
                    </header>

                    <OrderList
                        orders={orders}
                        filters={filters}
                        statusOptions={status_options}
                        actionUrl={sellerOrdersIndex.url()}
                        resetUrl={sellerOrdersIndex.url()}
                        counterpartyLabel="Pembeli"
                        emptyMessage="Belum ada pesanan masuk untuk produk Anda."
                        paginationLabel="Navigasi halaman pesanan masuk"
                        detailHref={(order) => sellerOrderShow(order.id)}
                    />
                </div>
            </div>
        </>
    );
}

SellerOrdersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Pesanan Masuk',
            href: sellerOrdersIndex(),
        },
    ],
};
