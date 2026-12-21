import type { NotificationSummary } from './notification';
import type { OrderSummary } from './order';

export type BuyerDashboardSummary = {
    total_orders: number;
    active_orders: number;
    completed_orders: number;
};

export type SellerDashboardSummary = {
    active_products: number;
    out_of_stock_products: number;
    pending_orders: number;
    total_orders: number;
};

export type DashboardSummary = {
    buyer: BuyerDashboardSummary;
    seller: SellerDashboardSummary | null;
};

export type DashboardProps = {
    summary: DashboardSummary;
    buyer_recent_orders: OrderSummary[];
    seller_recent_orders: OrderSummary[];
    recent_notifications: NotificationSummary[];
};
