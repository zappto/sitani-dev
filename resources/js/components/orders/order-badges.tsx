import type { ReactElement } from 'react';
import { Badge } from '@/components/ui/badge';
import type { OrderStatus, PaymentStatus } from '@/types';

type StatusBadgeProps = {
    status: OrderStatus;
    label: string;
};

type PaymentBadgeProps = {
    status: PaymentStatus;
    label: string;
};

function statusVariant(
    status: OrderStatus,
): 'default' | 'secondary' | 'destructive' {
    if (status === 'rejected' || status === 'cancelled') {
        return 'destructive';
    }

    if (status === 'completed') {
        return 'default';
    }

    return 'secondary';
}

export function OrderStatusBadge({
    status,
    label,
}: StatusBadgeProps): ReactElement {
    return (
        <Badge variant={statusVariant(status)} data-test="order-status">
            {label}
        </Badge>
    );
}

export function PaymentStatusBadge({
    status,
    label,
}: PaymentBadgeProps): ReactElement {
    return (
        <Badge
            variant={status === 'paid' ? 'default' : 'secondary'}
            data-test="order-payment-status"
        >
            {label}
        </Badge>
    );
}

type OrderBadgesProps = {
    status: OrderStatus;
    statusLabel: string;
    paymentStatus: PaymentStatus;
    paymentStatusLabel: string;
};

export function OrderBadges({
    status,
    statusLabel,
    paymentStatus,
    paymentStatusLabel,
}: OrderBadgesProps): ReactElement {
    return (
        <div className="flex flex-wrap items-center gap-2">
            <OrderStatusBadge status={status} label={statusLabel} />
            <PaymentStatusBadge
                status={paymentStatus}
                label={paymentStatusLabel}
            />
        </div>
    );
}
