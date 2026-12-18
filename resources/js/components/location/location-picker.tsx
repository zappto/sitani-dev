import { LocationCombobox } from '@/components/location/location-combobox';
import { LocationMapSection } from '@/components/location/location-map-section';
import { useLocationPicker } from '@/hooks/use-location-picker';
import type { LocationPickerValues } from '@/hooks/use-location-picker';

export type LocationPickerErrors = Record<string, string | undefined>;

type LocationPickerProps = {
    addressName: 'address' | 'location';
    addressLabel: string;
    addressRequired?: boolean;
    addressPlaceholder?: string;
    addressHint?: string;
    defaultValues: LocationPickerValues;
    errors: LocationPickerErrors;
};

const DEFAULT_HINT =
    'Ketik alamat lalu pilih saran untuk menetapkan lokasi. Anda juga bisa klik peta atau memakai GPS.';

export function LocationPicker({
    addressName,
    addressLabel,
    addressRequired = false,
    addressPlaceholder,
    addressHint,
    defaultValues,
    errors,
}: LocationPickerProps) {
    const picker = useLocationPicker(defaultValues);
    const hasPoint = picker.focusPoint !== null;

    return (
        <div className="space-y-5">
            <LocationCombobox
                id={addressName}
                label={addressLabel}
                required={addressRequired}
                placeholder={addressPlaceholder}
                hint={addressHint ?? DEFAULT_HINT}
                value={picker.address}
                error={errors[addressName]}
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

            {hasPoint && picker.addressLookup.status !== 'loading' && (
                <p
                    role="status"
                    className="text-sm font-medium text-primary-strong"
                >
                    Titik lokasi ditetapkan.
                </p>
            )}

            <input
                type="hidden"
                id="latitude"
                name="latitude"
                value={picker.latitude}
            />
            <input
                type="hidden"
                id="longitude"
                name="longitude"
                value={picker.longitude}
            />

            <p className="text-xs text-muted-foreground">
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
    );
}
