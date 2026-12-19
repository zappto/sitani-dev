import type { ReactElement } from 'react';
import { useState } from 'react';
import type { ChangeEvent } from 'react';
import InputError from '@/components/input-error';
import { LocationCombobox } from '@/components/location/location-combobox';
import { LocationMapSection } from '@/components/location/location-map-section';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import {
    formatCoordinate,
    useLocationPicker,
} from '@/hooks/use-location-picker';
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

type ManualCoordinateFieldsProps = {
    latitude: string;
    longitude: string;
    coordinateError: string | null;
    onLatitudeChange: (value: string) => void;
    onLongitudeChange: (value: string) => void;
};

function ManualCoordinateFields({
    latitude,
    longitude,
    coordinateError,
    onLatitudeChange,
    onLongitudeChange,
}: ManualCoordinateFieldsProps) {
    const [showError, setShowError] = useState(false);
    const visibleError = showError ? coordinateError : null;
    const describedBy =
        visibleError === null
            ? 'location-manual-hint'
            : 'location-manual-hint location-manual-error';

    function handleLatitudeChange(event: ChangeEvent<HTMLInputElement>): void {
        setShowError(false);
        onLatitudeChange(event.target.value);
    }

    function handleLongitudeChange(event: ChangeEvent<HTMLInputElement>): void {
        setShowError(false);
        onLongitudeChange(event.target.value);
    }

    return (
        <fieldset className="grid gap-3">
            <legend className="text-sm leading-none font-medium">
                Koordinat manual (opsional)
            </legend>
            <p
                id="location-manual-hint"
                className="text-sm text-muted-foreground"
            >
                Isi lintang dan bujur untuk menetapkan titik tanpa pencarian
                alamat. Kosongkan keduanya bila tidak diperlukan.
            </p>
            <div className="grid gap-3 sm:grid-cols-2">
                <div className="grid gap-2">
                    <Label
                        htmlFor="location-manual-latitude"
                        className="text-xs text-muted-foreground"
                    >
                        Lintang (latitude)
                    </Label>
                    <Input
                        id="location-manual-latitude"
                        name="location_manual_latitude"
                        type="text"
                        inputMode="decimal"
                        autoComplete="off"
                        placeholder="-6.9932"
                        value={latitude}
                        onChange={handleLatitudeChange}
                        onBlur={() => {
                            setShowError(true);
                        }}
                        className="h-12 w-full text-base"
                        data-test="location-manual-latitude"
                        aria-invalid={
                            visibleError !== null ? 'true' : undefined
                        }
                        aria-describedby={describedBy}
                    />
                </div>
                <div className="grid gap-2">
                    <Label
                        htmlFor="location-manual-longitude"
                        className="text-xs text-muted-foreground"
                    >
                        Bujur (longitude)
                    </Label>
                    <Input
                        id="location-manual-longitude"
                        name="location_manual_longitude"
                        type="text"
                        inputMode="decimal"
                        autoComplete="off"
                        placeholder="110.4203"
                        value={longitude}
                        onChange={handleLongitudeChange}
                        onBlur={() => {
                            setShowError(true);
                        }}
                        className="h-12 w-full text-base"
                        data-test="location-manual-longitude"
                        aria-invalid={
                            visibleError !== null ? 'true' : undefined
                        }
                        aria-describedby={describedBy}
                    />
                </div>
            </div>
            <InputError
                id="location-manual-error"
                role="status"
                message={visibleError ?? undefined}
            />
        </fieldset>
    );
}

type LocationSheetActionsProps = {
    canConfirm: boolean;
    onCancel: () => void;
    onConfirm: () => void;
};

function LocationSheetActions({
    canConfirm,
    onCancel,
    onConfirm,
}: LocationSheetActionsProps) {
    return (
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
                    onClick={onConfirm}
                    data-test="location-confirm-button"
                >
                    Tetapkan Lokasi
                </Button>
            </div>
        </div>
    );
}

function LocationSheetContent({
    defaultValues,
    onCancel,
    onConfirm,
}: LocationSheetContentProps) {
    const picker = useLocationPicker(defaultValues);
    const canConfirm =
        picker.address.trim() !== '' && picker.coordinateError === null;

    function handleConfirm(): void {
        if (!canConfirm) {
            return;
        }

        onConfirm({
            address: picker.address.trim(),
            latitude:
                picker.focusPoint === null
                    ? ''
                    : formatCoordinate(picker.focusPoint.latitude),
            longitude:
                picker.focusPoint === null
                    ? ''
                    : formatCoordinate(picker.focusPoint.longitude),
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
                    Ketik alamat, pilih saran, tetapkan titik di peta, atau isi
                    koordinat manual.
                </SheetDescription>
            </SheetHeader>

            <div className="flex-1 space-y-4 overflow-y-auto px-4 pb-4">
                <LocationCombobox
                    id="location-search"
                    label="Cari alamat atau tempat"
                    required={false}
                    placeholder="Contoh: Simpang Lima, Semarang"
                    hint="Ketik minimal 3 karakter, lalu pilih saran untuk menetapkan lokasi. Anda juga dapat mengisi koordinat manual di bawah."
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

                <ManualCoordinateFields
                    latitude={picker.latitude}
                    longitude={picker.longitude}
                    coordinateError={picker.coordinateError}
                    onLatitudeChange={picker.updateLatitude}
                    onLongitudeChange={picker.updateLongitude}
                />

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

            <LocationSheetActions
                canConfirm={canConfirm}
                onCancel={onCancel}
                onConfirm={handleConfirm}
            />
        </>
    );
}

export function LocationSheet({
    open,
    onOpenChange,
    defaultValues,
    onConfirm,
}: LocationSheetProps): ReactElement {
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
