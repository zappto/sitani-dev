import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import type { FlashToast } from '@/types/ui';

const isFlashToast = (value: unknown): value is FlashToast => {
    if (typeof value !== 'object' || value === null) {
        return false;
    }

    if (!('type' in value) || !('message' in value)) {
        return false;
    }

    return (
        typeof value.message === 'string' &&
        (value.type === 'success' ||
            value.type === 'info' ||
            value.type === 'warning' ||
            value.type === 'error')
    );
};

export function useFlashToast(): void {
    useEffect(() => {
        return router.on('flash', (event) => {
            const data: unknown = event.detail.flash['toast'];

            if (!isFlashToast(data)) {
                return;
            }

            toast[data.type](data.message);
        });
    }, []);
}
