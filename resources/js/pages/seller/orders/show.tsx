import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import SellerOrderController from '@/actions/App/Http/Controllers/Seller/OrderController';
import InputError from '@/components/input-error';
import { OrderActionSheet } from '@/components/orders/order-action-sheet';
import {
    OrderDetailContent,
    OrderDetailHeader,
} from '@/components/orders/order-detail-sections';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { index as sellerOrdersIndex } from '@/routes/seller/orders';
import type {
    OrderAction,
    OrderDetail,
    OrderStatus,
    PaymentStatus,
} from '@/types';

type Props = {
    order: OrderDetail;
};

type SellerActionConfig = {
    label: string;
    variant: 'default' | 'outline' | 'destructive';
    target:
        | { kind: 'status'; status: OrderStatus }
        | { kind: 'payment'; paymentStatus: PaymentStatus };
    confirm?: {
        title: string;
        description: string;
        confirmLabel: string;
    };
};

const SELLER_ACTIONS: Record<OrderAction, SellerActionConfig> = {
    accept: {
        label: 'Terima Pesanan',
        variant: 'default',
        target: { kind: 'status', status: 'accepted' },
    },
    process: {
        label: 'Proses Pesanan',
        variant: 'default',
        target: { kind: 'status', status: 'processing' },
    },
    ready_for_pickup: {
        label: 'Siap Diambil',
        variant: 'outline',
        target: { kind: 'status', status: 'ready_for_pickup' },
    },
    complete: {
        label: 'Selesaikan Pesanan',
        variant: 'default',
        target: { kind: 'status', status: 'completed' },
    },
    reject: {
        label: 'Tolak Pesanan',
        variant: 'destructive',
        target: { kind: 'status', status: 'rejected' },
        confirm: {
            title: 'Tolak pesanan ini?',
            description: 'Pesanan akan ditolak dan stok produk dikembalikan.',
            confirmLabel: 'Tolak Pesanan',
        },
    },
    cancel: {
        label: 'Batalkan Pesanan',
        variant: 'destructive',
        target: { kind: 'status', status: 'cancelled' },
        confirm: {
            title: 'Batalkan pesanan ini?',
            description:
                'Pesanan akan dibatalkan dan stok produk dikembalikan.',
            confirmLabel: 'Batalkan Pesanan',
        },
    },
    mark_paid: {
        label: 'Tandai Sudah Dibayar',
        variant: 'outline',
        target: { kind: 'payment', paymentStatus: 'paid' },
    },
    mark_unpaid: {
        label: 'Tandai Belum Dibayar',
        variant: 'outline',
        target: { kind: 'payment', paymentStatus: 'unpaid' },
    },
};

function BuyerInformation({ order }: { order: OrderDetail }) {
    return (
        <section
            className="space-y-2 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="order-buyer-heading"
            data-test="order-buyer-info"
        >
            <h2
                id="order-buyer-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Informasi Pembeli
            </h2>
            {order.buyer === null ? (
                <p className="text-sm text-muted-foreground">
                    Informasi pembeli belum tersedia.
                </p>
            ) : (
                <dl className="grid gap-2 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-muted-foreground">Nama</dt>
                        <dd className="font-medium break-words text-foreground">
                            {order.buyer.name}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Telepon</dt>
                        <dd className="font-medium break-words text-foreground">
                            {order.buyer.phone ?? 'Belum ada kontak'}
                        </dd>
                    </div>
                </dl>
            )}
        </section>
    );
}

function OrderActions({
    order,
    processingAction,
    onAction,
}: {
    order: OrderDetail;
    processingAction: OrderAction | null;
    onAction: (action: OrderAction) => void;
}) {
    const errors = usePage().props.errors;

    return (
        <section
            className="space-y-3 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
            aria-labelledby="order-actions-heading"
            data-test="order-actions"
        >
            <h2
                id="order-actions-heading"
                className="text-lg font-semibold tracking-tight"
            >
                Tindakan Pesanan
            </h2>
            {order.available_actions.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Tidak ada tindakan yang tersedia untuk pesanan ini.
                </p>
            ) : (
                <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                    {order.available_actions.map((action) => {
                        const config = SELLER_ACTIONS[action];

                        return (
                            <Button
                                key={action}
                                type="button"
                                variant={config.variant}
                                disabled={processingAction !== null}
                                className="h-12 w-full text-base font-semibold sm:h-11 sm:w-auto sm:text-[15px]"
                                onClick={() => {
                                    onAction(action);
                                }}
                                data-test={`order-action-${action}`}
                            >
                                {processingAction === action && <Spinner />}
                                {config.label}
                            </Button>
                        );
                    })}
                </div>
            )}
            <InputError message={errors.status} />
            <InputError message={errors.payment_status} />
        </section>
    );
}

function SellerOrderActionSheet({
    confirmConfig,
    isProcessing,
    onClose,
    onConfirm,
}: {
    confirmConfig: SellerActionConfig['confirm'];
    isProcessing: boolean;
    onClose: () => void;
    onConfirm: () => void;
}) {
    return (
        <OrderActionSheet
            open={confirmConfig !== undefined}
            title={confirmConfig?.title ?? ''}
            description={confirmConfig?.description ?? ''}
            confirmLabel={confirmConfig?.confirmLabel ?? ''}
            isProcessing={isProcessing}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
            onConfirm={onConfirm}
        />
    );
}

function useSellerOrderActions(order: OrderDetail) {
    const [processingAction, setProcessingAction] =
        useState<OrderAction | null>(null);
    const [confirmAction, setConfirmAction] = useState<OrderAction | null>(
        null,
    );

    function runAction(action: OrderAction): void {
        const config = SELLER_ACTIONS[action];
        setProcessingAction(action);

        if (config.target.kind === 'payment') {
            router.patch(
                SellerOrderController.updatePaymentStatus.url(order),
                { payment_status: config.target.paymentStatus },
                {
                    preserveScroll: true,
                    onFinish: () => {
                        setProcessingAction(null);
                    },
                },
            );

            return;
        }

        router.patch(
            SellerOrderController.updateStatus.url(order),
            { status: config.target.status },
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessingAction(null);
                    setConfirmAction(null);
                },
            },
        );
    }

    function handleAction(action: OrderAction): void {
        const config = SELLER_ACTIONS[action];

        if (config.confirm !== undefined) {
            setConfirmAction(action);

            return;
        }

        runAction(action);
    }

    const confirmConfig =
        confirmAction !== null
            ? SELLER_ACTIONS[confirmAction].confirm
            : undefined;

    return {
        confirmAction,
        confirmConfig,
        handleAction,
        processingAction,
        runAction,
        setConfirmAction,
    };
}

export default function SellerOrderShow({ order }: Props) {
    const {
        confirmAction,
        confirmConfig,
        handleAction,
        processingAction,
        runAction,
        setConfirmAction,
    } = useSellerOrderActions(order);

    return (
        <>
            <Head title={`Pesanan ${order.order_number}`} />

            <div className="px-4 py-5 sm:px-6 sm:py-6">
                <div
                    className="mx-auto max-w-3xl min-w-0 space-y-5 sm:space-y-6"
                    data-test="seller-order-detail"
                >
                    <Link
                        href={sellerOrdersIndex()}
                        className="inline-flex min-h-11 items-center text-sm font-medium text-primary-strong underline underline-offset-4"
                        data-test="order-back-link"
                    >
                        Kembali ke Pesanan Masuk
                    </Link>

                    <OrderDetailHeader
                        order={order}
                        title="Detail Pesanan Masuk"
                    />

                    <OrderActions
                        order={order}
                        processingAction={processingAction}
                        onAction={handleAction}
                    />

                    <OrderDetailContent order={order}>
                        <BuyerInformation order={order} />
                    </OrderDetailContent>
                </div>
            </div>

            <SellerOrderActionSheet
                confirmConfig={confirmConfig}
                isProcessing={processingAction !== null}
                onClose={() => {
                    if (processingAction === null) {
                        setConfirmAction(null);
                    }
                }}
                onConfirm={() => {
                    if (confirmAction !== null) {
                        runAction(confirmAction);
                    }
                }}
            />
        </>
    );
}

SellerOrderShow.layout = {
    breadcrumbs: [
        {
            title: 'Pesanan Masuk',
            href: sellerOrdersIndex(),
        },
    ],
};
