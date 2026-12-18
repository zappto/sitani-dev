import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { LocationCombobox } from '@/components/location/location-combobox';
import { LocationMapSection } from '@/components/location/location-map-section';
import { useLocationPicker } from '@/hooks/use-location-picker';
import type { LocationPickerValues } from '@/hooks/use-location-picker';

type LocationSheetProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    defaultValues: LocationPickerValues;
    onConfirm: (values: LocationPickerValues) => void;
};

type LocationSheetContentProps = {
    defaultValues: LocationPickerValues;
    onCancel: () => void;
    onConfirm: (values: LocationPickerValues) => void;
};

function LocationSheetContent({
    defaultValues,
    onCancel,
    onConfirm,
}: LocationSheetContentProps) {
    const picker = useLocationPicker(defaultValues);
    const canConfirm =
        picker.focusPoint !== null && picker.address.trim() !== '';

    function handleConfirm(): void {
        if (!canConfirm) {
            return;
        }

        onConfirm({
            address: picker.address.trim(),
            latitude: picker.latitude,
            longitude: picker.longitude,
        });
    }

    return (
        <>
            <div
                aria-hidden="true"
                className="mx-auto mt-3 h-1.5 w-10 shrink-0 rounded-full bg-border"
            />
            <SheetHeader className="px-4 pt-0 pb-2 text-left">
                <SheetTitle>Pilih Lokasi</SheetTitle>
                <SheetDescription>
                    Ketik alamat, pilih saran, atau tetapkan titik di peta.
                </SheetDescription>
            </SheetHeader>

            <div className="flex-1 space-y-4 overflow-y-auto px-4 pb-4">
                <LocationCombobox
                    id="location-search"
                    label="Cari alamat atau tempat"
                    required={false}
                    placeholder="Contoh: Simpang Lima, Semarang"
                    hint="Ketik minimal 3 karakter, lalu pilih saran untuk menetapkan lokasi."
                    value={picker.address}
                    error={undefined}
                    state={picker.searchState}
                    onChange={picker.updateAddress}
                    onSelect={picker.selectResult}
                />

                <LocationMapSection
                    latitude={picker.focusPoint?.latitude ?? null}
                    longitude={picker.focusPoint?.longitude ?? null}
                    viewport={picker.viewport}
                    addressLookup={picker.addressLookup}
                    onViewportChange={picker.onViewportChange}
                    onSelect={picker.selectPoint}
                />

                {picker.focusPoint !== null &&
                    picker.addressLookup.status !== 'loading' && (
                        <p
                            role="status"
                            className="text-sm font-medium text-primary-strong"
                        >
                            Titik lokasi ditetapkan.
                        </p>
                    )}

                <p className="text-xs break-words text-muted-foreground">
                    Pencarian lokasi oleh{' '}
                    <a
                        href="https://www.geoapify.com/"
                        target="_blank"
                        rel="noopener noreferrer"
                        className="text-primary-strong underline underline-offset-4"
                    >
                        Geoapify
                    </a>
                    . Data peta © OpenStreetMap contributors.
                </p>
            </div>

            <div className="border-t border-border bg-background px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom,0px))]">
                <div className="flex flex-col-reverse gap-2 sm:flex-row">
                    <Button
                        type="button"
                        variant="outline"
                        className="h-12 flex-1"
                        onClick={onCancel}
                        data-test="location-cancel-button"
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        className="h-12 flex-1"
                        disabled={!canConfirm}
                        onClick={handleConfirm}
                        data-test="location-confirm-button"
                    >
                        Tetapkan Lokasi
                    </Button>
                </div>
            </div>
        </>
    );
}

export function LocationSheet({
    open,
    onOpenChange,
    defaultValues,
    onConfirm,
}: LocationSheetProps) {
    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="bottom"
                data-test="location-sheet"
                className="max-h-[92dvh] w-full max-w-none gap-0 overflow-hidden rounded-t-2xl border-x-0 border-b-0 p-0 motion-reduce:animate-none [&>button]:top-3 [&>button]:right-3 [&>button]:flex [&>button]:size-11 [&>button]:items-center [&>button]:justify-center"
            >
                {open && (
                    <LocationSheetContent
                        defaultValues={defaultValues}
                        onCancel={() => {
                            onOpenChange(false);
                        }}
                        onConfirm={(values) => {
                            onConfirm(values);
                            onOpenChange(false);
                        }}
                    />
                )}
            </SheetContent>
        </Sheet>
    );
}
