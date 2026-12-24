import type { PublicReview } from './review';

export type CatalogCategory = {
    id: string;
    name: string;
};

export type CatalogProduct = {
    id: string;
    name: string;
    price: number;
    unit: string;
    stock: number;
    is_orderable: boolean;
    image_url: string | null;
    location: string;
    category: CatalogCategory | null;
    seller_name: string | null;
    distance_km: number | null;
    rating_average: number | null;
    rating_count: number;
};

export type CatalogFilters = {
    category_id: string | null;
    min_price: number | null;
    max_price: number | null;
    address: string | null;
    latitude: number | null;
    longitude: number | null;
    radius_km: number | null;
};

export type CatalogProductPage = {
    data: CatalogProduct[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        total: number;
    };
};

export type ProductSeller = {
    id: string;
    seller_name: string;
    description: string | null;
    contact: string;
    location: string;
    profile_url: string;
    whatsapp_url: string | null;
    rating_average: number | null;
    rating_count: number;
};

export type ProductDetail = {
    id: string;
    name: string;
    description: string | null;
    price: number;
    unit: string;
    stock: number;
    is_orderable: boolean;
    can_report: boolean;
    image_url: string | null;
    location: string;
    category: CatalogCategory | null;
    rating_average: number | null;
    rating_count: number;
    reviews: PublicReview[];
    seller: ProductSeller | null;
};
