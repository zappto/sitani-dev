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
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="bottom"
                data-test="deactivate-product-sheet"
                className="max-h-[85dvh] w-full max-w-none gap-3 overflow-y-auto rounded-t-2xl border-x-0 border-b-0 p-0 pb-[max(1rem,env(safe-area-inset-bottom,0px))] data-[state=closed]:duration-200 data-[state=open]:duration-200"
            >
                <div
                    aria-hidden="true"
                    className="mx-auto mt-3 h-1.5 w-10 shrink-0 rounded-full bg-border"
                />
                <SheetHeader className="px-4 pt-0 text-left">
                    <SheetTitle>Nonaktifkan produk ini?</SheetTitle>
                    <SheetDescription>
                        {productName} tidak akan tampil di katalog publik. Data
                        produk tetap tersimpan.
                    </SheetDescription>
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
                        data-test="cancel-deactivate-button"
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        className="h-12 w-full text-base font-semibold sm:h-11 sm:flex-1 sm:text-sm"
                        disabled={isProcessing}
                        onClick={onConfirm}
                        data-test="confirm-deactivate-button"
                    >
                        {isProcessing && <Spinner />}
                        Nonaktifkan
                    </Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>
    );
}
