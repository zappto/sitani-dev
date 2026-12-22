export type ReviewStatus = 'visible' | 'hidden';

export type PublicReview = {
    id: string;
    rating: number;
    body: string | null;
    created_at: string | null;
};

export type OrderReview = {
    rating: number;
    body: string | null;
    status: ReviewStatus;
    status_label: string;
    created_at: string | null;
};

export type ReviewOrderContext = {
    id: string;
    order_number: string;
    product_name: string | null;
    rating: number | null;
};
