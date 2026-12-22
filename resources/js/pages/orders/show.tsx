import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import OrderController from '@/actions/App/Http/Controllers/OrderController';
import InputError from '@/components/input-error';
import { OrderActionSheet } from '@/components/orders/order-action-sheet';
import {
    OrderDetailContent,
    OrderDetailHeader,
} from '@/components/orders/order-detail-sections';
import { OrderReviewSection } from '@/components/reviews/order-review-section';
import { Button } from '@/components/ui/button';
import { index as ordersIndex } from '@/routes/orders';
import type { OrderDetail } from '@/types';

type Props = {
    order: OrderDetail;
};

function SellerInformation({ order }: { order: OrderDetail }) {
    return (
        <section
            className="space-y-2 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="order-seller-heading"
            data-test="order-seller-info"
        >
            <h2
                id="order-seller-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Informasi Penjual
            </h2>
            {order.seller === null ? (
                <p className="text-sm text-muted-foreground">
                    Informasi penjual belum tersedia.
                </p>
            ) : (
                <dl className="grid gap-2 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-muted-foreground">Nama usaha</dt>
                        <dd className="font-medium break-words text-foreground">
                            {order.seller.seller_name}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Kontak</dt>
                        <dd className="font-medium break-words text-foreground">
                            {order.seller.contact}
                        </dd>
                    </div>
                    <div className="sm:col-span-2">
                        <dt className="text-muted-foreground">Lokasi</dt>
                        <dd className="font-medium break-words text-foreground">
                            {order.seller.location}
                        </dd>
                    </div>
                </dl>
            )}
        </section>
    );
}

export default function OrderShow({ order }: Props) {
    const [isCancelOpen, setIsCancelOpen] = useState(false);
    const [isCancelling, setIsCancelling] = useState(false);
    const errors = usePage().props.errors;
    const canCancel = order.available_actions.includes('cancel');

    function confirmCancel(): void {
        setIsCancelling(true);
        router.patch(
            OrderController.cancel.url(order),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    setIsCancelling(false);
                    setIsCancelOpen(false);
                },
            },
        );
    }

    return (
        <>
            <Head title={`Pesanan ${order.order_number}`} />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div
                    className="mx-auto max-w-3xl min-w-0 space-y-5 sm:space-y-6"
                    data-test="buyer-order-detail"
                >
                    <Link
                        href={ordersIndex()}
                        className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                        data-test="order-back-link"
                    >
                        Kembali ke Pesanan Saya
                    </Link>

                    <OrderDetailHeader order={order} title="Detail Pesanan" />

                    <OrderReviewSection order={order} />

                    {canCancel && (
                        <section
                            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
                            aria-labelledby="order-actions-heading"
                        >
                            <h2
                                id="order-actions-heading"
                                className="text-lg font-semibold tracking-tight"
                            >
                                Tindakan Pesanan
                            </h2>
                            <Button
                                type="button"
                                variant="destructive"
                                className="h-12 w-full text-base font-semibold sm:h-11 sm:w-auto sm:text-[15px]"
                                onClick={() => {
                                    setIsCancelOpen(true);
                                }}
                                data-test="order-action-cancel"
                            >
                                Batalkan Pesanan
                            </Button>
                            <InputError message={errors.status} />
                        </section>
                    )}

                    <OrderDetailContent order={order}>
                        <SellerInformation order={order} />
                    </OrderDetailContent>
                </div>
            </div>

            <OrderActionSheet
                open={isCancelOpen}
                title="Batalkan pesanan ini?"
                description={`Pesanan ${order.order_number} akan dibatalkan dan stok produk dikembalikan.`}
                confirmLabel="Batalkan Pesanan"
                isProcessing={isCancelling}
                onOpenChange={(open) => {
                    if (!isCancelling) {
                        setIsCancelOpen(open);
                    }
                }}
                onConfirm={confirmCancel}
            />
        </>
    );
}

OrderShow.layout = {
    breadcrumbs: [
        {
            title: 'Pesanan Saya',
            href: ordersIndex(),
        },
    ],
};
