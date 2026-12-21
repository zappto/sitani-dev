import type { ReactElement } from 'react';
import { useState } from 'react';
import { LocationSheet } from '@/components/location/location-sheet';
import { LocationTriggerField } from '@/components/location/location-trigger-field';
import type { LocationPickerValues } from '@/hooks/use-location-picker';

export type LocationPickerErrors = Record<string, string | undefined>;

type LocationFormValues = {
    address: string;
    latitude: string;
    longitude: string;
};

type LocationPickerProps = {
    addressName: 'address' | 'location';
    addressLabel: string;
    addressRequired?: boolean;
    addressPlaceholder?: string;
    addressHint?: string;
    defaultValues: LocationPickerValues;
    errors: LocationPickerErrors;
    onChange?: (values: LocationPickerValues) => void;
};

function toFormValues(values: LocationPickerValues): LocationFormValues {
    return {
        address: values.address ?? '',
        latitude: values.latitude ?? '',
        longitude: values.longitude ?? '',
    };
}

function firstError(
    errors: LocationPickerErrors,
    addressName: 'address' | 'location',
): string | undefined {
    return errors[addressName] ?? errors['latitude'] ?? errors['longitude'];
}

function buildDescribedBy(
    addressName: 'address' | 'location',
    hint: string | undefined,
    error: string | undefined,
): string | undefined {
    return (
        [
            hint ? `${addressName}-hint` : null,
            error ? `${addressName}-error` : null,
        ]
            .filter((item): item is string => item !== null)
            .join(' ') || undefined
    );
}

function hasCoordinatePair(values: LocationFormValues): boolean {
    return values.latitude.trim() !== '' && values.longitude.trim() !== '';
}

export function LocationPicker({
    addressName,
    addressLabel,
    addressRequired = false,
    addressPlaceholder,
    addressHint,
    defaultValues,
    errors,
    onChange,
}: LocationPickerProps): ReactElement {
    const [values, setValues] = useState<LocationFormValues>(() =>
        toFormValues(defaultValues),
    );
    const [isOpen, setIsOpen] = useState(false);
    const error = firstError(errors, addressName);
    const describedBy = buildDescribedBy(addressName, addressHint, error);
    const hasPoint = hasCoordinatePair(values);

    return (
        <div className="grid gap-2">
            <LocationTriggerField
                addressName={addressName}
                label={addressLabel}
                required={addressRequired}
                placeholder={addressPlaceholder}
                hint={addressHint}
                value={values.address}
                hasPoint={hasPoint}
                error={error}
                describedBy={describedBy}
                labelId={`${addressName}-label`}
                valueId={`${addressName}-value`}
                onOpen={() => {
                    setIsOpen(true);
                }}
                onClear={() => {
                    setValues({ address: '', latitude: '', longitude: '' });
                    onChange?.({
                        address: null,
                        latitude: null,
                        longitude: null,
                    });
                }}
            />

            <input
                type="hidden"
                id={addressName}
                name={addressName}
                value={values.address}
            />
            <input
                type="hidden"
                id="latitude"
                name="latitude"
                value={values.latitude}
            />
            <input
                type="hidden"
                id="longitude"
                name="longitude"
                value={values.longitude}
            />

            <LocationSheet
                open={isOpen}
                onOpenChange={setIsOpen}
                defaultValues={values}
                onConfirm={(nextValues) => {
                    setValues(toFormValues(nextValues));
                    onChange?.(nextValues);
                }}
            />
        </div>
    );
}
