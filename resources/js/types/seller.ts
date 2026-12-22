export type SellerProfileFieldValues = {
    seller_name: string;
    description: string | null;
    contact: string;
    location: string;
    latitude: string | null;
    longitude: string | null;
};

export type SellerProfileStatus = 'active' | 'suspended';

export type SellerProfile = SellerProfileFieldValues & {
    id: string;
    status: SellerProfileStatus;
    whatsapp_url: string | null;
    rating_average: number | null;
    rating_count: number;
};

export type PublicSellerProfile = Omit<SellerProfile, 'latitude' | 'longitude'>;

export type SellerProduct = {
    id: string;
    name: string;
    price: number;
    unit: string;
    stock: number;
    image_url: string | null;
    rating_average: number | null;
    rating_count: number;
};

export type SellerProductsPage = {
    data: SellerProduct[];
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
