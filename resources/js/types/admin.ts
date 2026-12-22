import type { ProductStatus } from './product';
import type { ReviewStatus } from './review';

export type UserRole = 'buyer' | 'admin';
export type UserStatus = 'active' | 'suspended';
export type SellerStatus = 'active' | 'suspended';
export type ReportStatus = 'open' | 'resolved' | 'dismissed';
export type ReportReason = 'not_as_described' | 'prohibited' | 'other';

export type Paginated<T> = {
    data: T[];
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

export type AdminDashboardSummary = {
    users: number;
    active_sellers: number;
    active_products: number;
    open_reports: number;
};

export type AdminUserSummary = {
    id: string;
    name: string;
    email: string;
    role: UserRole;
    role_label: string;
    status: UserStatus;
    status_label: string;
    created_at: string | null;
};

export type AdminSellerSummary = {
    id: string;
    seller_name: string;
    description: string | null;
    contact: string;
    location: string;
    status: SellerStatus;
    status_label: string;
};

export type AdminUserDetail = AdminUserSummary & {
    phone: string | null;
    address: string | null;
    latitude: string | null;
    longitude: string | null;
    email_verified_at: string | null;
    seller: AdminSellerSummary | null;
};

export type AdminSeller = {
    id: string;
    user_id: string;
    seller_name: string;
    description: string | null;
    contact: string;
    location: string;
    status: SellerStatus;
    status_label: string;
    created_at: string | null;
    user: {
        id: string;
        name: string;
        email: string;
        status: UserStatus;
        status_label: string;
    };
};

export type AdminProductSeller = {
    user_id: string;
    seller_name: string;
    contact: string | null;
    location: string | null;
    status: SellerStatus | null;
    status_label: string | null;
};

export type AdminProduct = {
    id: string;
    name: string;
    price: number;
    unit: string;
    stock: number;
    status: ProductStatus;
    status_label: string;
    image_url: string | null;
    location: string;
    created_at: string | null;
    category: {
        id: string;
        name: string;
    } | null;
    seller: AdminProductSeller | null;
};

export type AdminReport = {
    id: string;
    reason: ReportReason;
    reason_label: string;
    details: string | null;
    status: ReportStatus;
    status_label: string;
    admin_note: string | null;
    created_at: string | null;
    handled_at: string | null;
    product_name: string;
    reporter: {
        id: string;
        name: string;
        email: string;
    } | null;
    product: {
        id: string;
        name: string;
        status: ProductStatus;
        status_label: string;
        seller_name: string;
    } | null;
    handled_by: {
        id: string;
        name: string;
    } | null;
};

export type ReportReasonOption = {
    value: ReportReason;
    label: string;
};

export type ReportProduct = {
    id: string;
    name: string;
    image_url: string | null;
    seller_name: string | null;
};

export type AdminReview = {
    id: string;
    rating: number;
    body: string | null;
    status: ReviewStatus;
    status_label: string;
    created_at: string | null;
    buyer: {
        name: string;
    } | null;
    product: {
        id: string;
        name: string;
    } | null;
    seller: {
        id: string;
        seller_name: string;
    } | null;
};

export type AdminUsersPage = Paginated<AdminUserSummary>;
export type AdminSellersPage = Paginated<AdminSeller>;
export type AdminProductsPage = Paginated<AdminProduct>;
export type AdminReportsPage = Paginated<AdminReport>;
export type AdminReviewsPage = Paginated<AdminReview>;
