import type { ReactElement } from 'react';
import InputError from '@/components/input-error';
import { LocationPicker } from '@/components/location/location-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { SellerProfileFieldValues } from '@/types';

type FieldError = string | undefined;

type SellerTextFieldProps = {
    id: string;
    label: string;
    error: FieldError;
    defaultValue: string;
    autoComplete: string;
    type?: 'text' | 'tel';
    inputMode?: 'text' | 'tel' | 'decimal';
    placeholder?: string;
    hint?: string;
    maxLength?: number;
    pattern?: string;
    required?: boolean;
};

function buildDescribedBy(
    id: string,
    hint: string | undefined,
    error: FieldError,
): string | undefined {
    return (
        [hint ? `${id}-hint` : null, error ? `${id}-error` : null]
            .filter((value): value is string => value !== null)
            .join(' ') || undefined
    );
}

function SellerTextField({
    id,
    label,
    error,
    defaultValue,
    autoComplete,
    type = 'text',
    inputMode,
    placeholder,
    hint,
    maxLength,
    pattern,
    required = false,
}: SellerTextFieldProps) {
    const hintId = `${id}-hint`;
    const errorId = `${id}-error`;

    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>
                {label}
                {required && (
                    <span aria-hidden="true" className="ml-1 text-destructive">
                        *
                    </span>
                )}
            </Label>

            {hint && (
                <p id={hintId} className="text-sm text-muted-foreground">
                    {hint}
                </p>
            )}

            <Input
                id={id}
                name={id}
                type={type}
                className="block h-12 w-full text-base"
                defaultValue={defaultValue}
                required={required}
                autoComplete={autoComplete}
                inputMode={inputMode}
                placeholder={placeholder}
                maxLength={maxLength}
                pattern={pattern}
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={buildDescribedBy(id, hint, error)}
            />

            <InputError id={errorId} className="mt-2" message={error} />
        </div>
    );
}

type SellerDescriptionFieldProps = {
    defaultValue: string;
    error: FieldError;
};

function SellerDescriptionField({
    defaultValue,
    error,
}: SellerDescriptionFieldProps) {
    const id = 'description';
    const hint = 'Opsional, maksimal 1000 karakter.';
    const hintId = `${id}-hint`;
    const errorId = `${id}-error`;

    return (
        <div className="grid gap-2">
            <Label htmlFor={id}>Deskripsi usaha</Label>
            <p id={hintId} className="text-sm text-muted-foreground">
                {hint}
            </p>
            <textarea
                id={id}
                name={id}
                rows={4}
                maxLength={1000}
                defaultValue={defaultValue}
                placeholder="Ceritakan hasil pertanian yang Anda tawarkan."
                className="flex min-h-28 w-full rounded-md border border-input bg-transparent px-3 py-3 text-base shadow-xs transition-[color,box-shadow] outline-none selection:bg-primary selection:text-primary-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={buildDescribedBy(id, hint, error)}
            />
            <InputError id={errorId} className="mt-2" message={error} />
        </div>
    );
}

type SellerProfileFieldsProps = {
    defaultValues: SellerProfileFieldValues;
    errors: Record<string, FieldError>;
};

export function SellerProfileFields({
    defaultValues,
    errors,
}: SellerProfileFieldsProps): ReactElement {
    return (
        <>
            <SellerTextField
                id="seller_name"
                label="Nama usaha atau penjual"
                error={errors['seller_name']}
                defaultValue={defaultValues.seller_name}
                autoComplete="organization"
                placeholder="Contoh: Kelompok Tani Makmur"
                maxLength={255}
                required
            />

            <SellerDescriptionField
                defaultValue={defaultValues.description ?? ''}
                error={errors['description']}
            />

            <SellerTextField
                id="contact"
                label="Nomor kontak"
                type="tel"
                error={errors['contact']}
                defaultValue={defaultValues.contact}
                autoComplete="tel"
                inputMode="tel"
                placeholder="081234567890"
                hint="8-15 digit angka, awalan + opsional."
                maxLength={30}
                pattern="[+]?[0-9]{8,15}"
                required
            />

            <LocationPicker
                addressName="location"
                addressLabel="Lokasi usaha"
                addressRequired
                addressPlaceholder="Kota atau alamat usaha"
                defaultValues={{
                    address: defaultValues.location,
                    latitude: defaultValues.latitude,
                    longitude: defaultValues.longitude,
                }}
                errors={errors}
            />
        </>
    );
}
