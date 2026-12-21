import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> extends HTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            unreadNotificationsCount: number;
            sidebarOpen: boolean;
            errors: Record<string, string | undefined>;
            [key: string]: unknown;
        };
    }
}
