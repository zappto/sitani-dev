import type { ReactElement } from 'react';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';

type Props = {
    open: boolean;
    title: string;
    description: string;
    confirmLabel: string;
    confirmVariant?: 'destructive' | 'default';
    isProcessing: boolean;
    sheetTestId: string;
    cancelTestId: string;
    confirmTestId: string;
    onOpenChange: (open: boolean) => void;
    onConfirm: () => void;
};

export function ConfirmActionSheet({
    open,
    title,
    description,
    confirmLabel,
    confirmVariant = 'destructive',
    isProcessing,
    sheetTestId,
    cancelTestId,
    confirmTestId,
    onOpenChange,
    onConfirm,
}: Props): ReactElement {
    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="bottom"
                data-test={sheetTestId}
                className="max-h-[85dvh] w-full max-w-none gap-3 overflow-y-auto rounded-t-2xl border-x-0 border-b-0 p-0 pb-[max(1rem,env(safe-area-inset-bottom,0px))] data-[state=closed]:duration-200 data-[state=open]:duration-200"
            >
                <div
                    aria-hidden="true"
                    className="mx-auto mt-3 h-1.5 w-10 shrink-0 rounded-full bg-border"
                />
                <SheetHeader className="px-4 pt-0 text-left">
                    <SheetTitle>{title}</SheetTitle>
                    <SheetDescription>{description}</SheetDescription>
                </SheetHeader>

                <SheetFooter className="gap-2 px-4 pb-4 sm:flex-row">
                    <Button
                        type="button"
                        variant="outline"
                        className="h-12 w-full text-base font-semibold sm:h-11 sm:flex-1 sm:text-sm"
                        autoFocus
                        disabled={isProcessing}
                        onClick={() => {
                            onOpenChange(false);
                        }}
                        data-test={cancelTestId}
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        variant={confirmVariant}
                        className="h-12 w-full text-base font-semibold sm:h-11 sm:flex-1 sm:text-sm"
                        disabled={isProcessing}
                        onClick={onConfirm}
                        data-test={confirmTestId}
                    >
                        {isProcessing && <Spinner />}
                        {confirmLabel}
                    </Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>
    );
}
