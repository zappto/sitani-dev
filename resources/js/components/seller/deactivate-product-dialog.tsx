import type { ReactElement } from 'react';
import { ConfirmActionSheet } from '@/components/confirm-action-sheet';

type DeactivateProductDialogProps = {
    open: boolean;
    productName: string;
    isProcessing: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
};

export function DeactivateProductDialog({
    open,
    productName,
    isProcessing,
    onOpenChange,
    onConfirm,
}: DeactivateProductDialogProps): ReactElement {
    return (
        <ConfirmActionSheet
            open={open}
            title="Nonaktifkan produk ini?"
            description={`${productName} tidak akan tampil di katalog publik. Data produk tetap tersimpan.`}
            confirmLabel="Nonaktifkan"
            isProcessing={isProcessing}
            sheetTestId="deactivate-product-sheet"
            cancelTestId="cancel-deactivate-button"
            confirmTestId="confirm-deactivate-button"
            onOpenChange={onOpenChange}
            onConfirm={onConfirm}
        />
    );
}
