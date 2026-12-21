import { Head } from '@inertiajs/react';
import { OrderList } from '@/components/orders/order-list';
import { index as ordersIndex, show as orderShow } from '@/routes/orders';
import { index as productsIndex } from '@/routes/products';
import type { OrderFilters, OrderPage, OrderStatusOption } from '@/types';

type Props = {
    orders: OrderPage;
    filters: OrderFilters;
    status_options: OrderStatusOption[];
};

export default function OrdersIndex({
    orders,
    filters,
    status_options,
}: Props) {
    return (
        <>
            <Head title="Pesanan Saya" />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div className="mx-auto max-w-4xl min-w-0 space-y-5 sm:space-y-6">
                    <header className="space-y-1">
                        <h1 className="text-xl font-semibold tracking-tight sm:text-2xl">
                            Pesanan Saya
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Pantau status pesanan dan riwayat pembelian hasil
                            pertanian Anda.
                        </p>
                    </header>

                    <OrderList
                        orders={orders}
                        filters={filters}
                        statusOptions={status_options}
                        actionUrl={ordersIndex.url()}
                        resetUrl={ordersIndex.url()}
                        counterpartyLabel="Penjual"
                        emptyMessage="Belum ada pesanan. Temukan produk di katalog untuk mulai memesan."
                        emptyAction={{
                            href: productsIndex(),
                            label: 'Lihat katalog produk',
                        }}
                        paginationLabel="Navigasi halaman pesanan"
                        detailHref={(order) => orderShow(order.id)}
                    />
                </div>
            </div>
        </>
    );
}

OrdersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Pesanan Saya',
            href: ordersIndex(),
        },
    ],
};
