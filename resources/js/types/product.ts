export type ProductStatus = 'active' | 'inactive';

export type ManagedProductSummary = {
    id: string;
    name: string;
    price: number;
    unit: string;
    stock: number;
    status: ProductStatus;
    image_url: string | null;
    category: {
        id: string;
        name: string;
    } | null;
};

export type ManagedProduct = {
    id: string;
    name: string;
    description: string | null;
    category_id: string | null;
    price: number;
    unit: string;
    stock: number;
    location: string;
    latitude: string | null;
    longitude: string | null;
    image_url: string | null;
    status: ProductStatus;
};

export type ManagedProductsPage = {
    data: ManagedProductSummary[];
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
