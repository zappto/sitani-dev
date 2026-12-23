export type SalesPeriodValue = '7d' | '30d' | '90d';

export type ReportPeriodOption = {
    value: SalesPeriodValue;
    label: string;
};

export type SellerSalesSummary = {
    revenue: number;
    total_orders: number;
    completed_orders: number;
};

export type TopSellingProduct = {
    product_id: string | null;
    product_name: string;
    unit: string;
    quantity_sold: number;
    revenue: number;
};

export type SellerReportProps = {
    period: SalesPeriodValue;
    period_options: ReportPeriodOption[];
    range: {
        from: string;
        to: string;
    };
    summary: SellerSalesSummary;
    top_products: TopSellingProduct[];
};
