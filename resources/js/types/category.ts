export type CategoryStatus = 'active' | 'inactive';

export type Category = {
    id: string;
    name: string;
    description: string | null;
    status: CategoryStatus;
};

export type CategoryOption = {
    id: string;
    name: string;
    status: CategoryStatus;
};

export type CategoryPage = {
    data: Category[];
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
