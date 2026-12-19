export type User = {
    name: string;
    email: string;
    avatar?: string;
};

export type ProfileUser = User & {
    phone: string | null;
    address: string | null;
    latitude: string | null;
    longitude: string | null;
    email_verified_at: string | null;
};

export type Auth = {
    user: User | null;
    isSeller: boolean;
    isAdmin: boolean;
};

export type Passkey = {
    id: string;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};
