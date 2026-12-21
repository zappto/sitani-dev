import type { ReactElement } from 'react';
import { ConfirmActionSheet } from '@/components/confirm-action-sheet';

type Props = {
    open: boolean;
    title: string;
    description: string;
    confirmLabel: string;
    isProcessing: boolean;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
};

export function OrderActionSheet({
    open,
    title,
    description,
    confirmLabel,
    isProcessing,
    onOpenChange,
    onConfirm,
}: Props): ReactElement {
    return (
        <ConfirmActionSheet
            open={open}
            title={title}
            description={description}
            confirmLabel={confirmLabel}
            isProcessing={isProcessing}
            sheetTestId="order-action-sheet"
            cancelTestId="cancel-order-action-button"
            confirmTestId="confirm-order-action"
            onOpenChange={onOpenChange}
            onConfirm={onConfirm}
        />
    );
}
