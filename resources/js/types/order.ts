import type { OrderReview } from './review';

export type OrderStatus =
    | 'pending'
    | 'accepted'
    | 'processing'
    | 'ready_for_pickup'
    | 'completed'
    | 'rejected'
    | 'cancelled';

export type PaymentStatus = 'unpaid' | 'paid';

export type OrderAction =
    | 'accept'
    | 'reject'
    | 'cancel'
    | 'process'
    | 'ready_for_pickup'
    | 'complete'
    | 'mark_paid'
    | 'mark_unpaid';

export type OrderStatusOption = {
    value: OrderStatus;
    label: string;
};

export type OrderItem = {
    product_id: string | null;
    product_name: string;
    quantity: number;
    unit: string;
    price: number;
    subtotal: number;
};

export type OrderStatusHistory = {
    previous_status: OrderStatus | null;
    previous_status_label: string | null;
    new_status: OrderStatus;
    new_status_label: string;
    changed_by_name: string | null;
    note: string | null;
    created_at: string;
};

export type OrderSummary = {
    id: string;
    order_number: string;
    status: OrderStatus;
    status_label: string;
    payment_status: PaymentStatus;
    payment_status_label: string;
    total_amount: number;
    created_at: string;
    counterparty_name: string | null;
    items: OrderItem[];
};

export type OrderPage = {
    data: OrderSummary[];
    links: {
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        total: number;
    };
};

export type OrderFilters = {
    status: OrderStatus | null;
};

export type OrderDetail = {
    id: string;
    order_number: string;
    status: OrderStatus;
    status_label: string;
    payment_status: PaymentStatus;
    payment_status_label: string;
    total_amount: number;
    notes: string | null;
    created_at: string;
    items: OrderItem[];
    histories: OrderStatusHistory[];
    available_actions: OrderAction[];
    seller: {
        seller_name: string;
        contact: string;
        location: string;
    } | null;
    buyer: {
        name: string;
        phone: string | null;
    } | null;
    can_review?: boolean;
    review?: OrderReview | null;
};
