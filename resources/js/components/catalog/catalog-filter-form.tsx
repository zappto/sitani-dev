import type { FormDataConvertible } from '@inertiajs/core';
import { Link, useForm, usePage } from '@inertiajs/react';
import type { ReactElement, SubmitEvent } from 'react';
import InputError from '@/components/input-error';
import { LocationPicker } from '@/components/location/location-picker';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatCoordinate } from '@/hooks/use-location-picker';
import type { LocationPickerValues } from '@/hooks/use-location-picker';
import { index } from '@/routes/products';
import type { CatalogFilters, CategoryOption } from '@/types';

type FilterErrors = Record<string, string | undefined>;

type CatalogFilterFormProps = {
    q: string | null;
    filters: CatalogFilters;
    categories: CategoryOption[];
    hasFilters: boolean;
};

type CatalogFormData = {
    q: string;
    category_id: string;
    min_price: string;
    max_price: string;
    address: string;
    latitude: string;
    longitude: string;
    radius_km: string;
};

type FilterFieldsProps = {
    data: CatalogFormData;
    categories: CategoryOption[];
    errors: FilterErrors;
    onFieldChange: (field: keyof CatalogFormData, value: string) => void;
    onLocationChange: (values: LocationPickerValues) => void;
};

type PriceFieldProps = {
    field: 'min_price' | 'max_price';
    value: string;
    error: string | undefined;
    onChange: (value: string) => void;
};

function formDataFromFilters(
    q: string | null,
    filters: CatalogFilters,
): CatalogFormData {
    return {
        q: q ?? '',
        category_id: filters.category_id ?? '',
        min_price: filters.min_price === null ? '' : String(filters.min_price),
        max_price: filters.max_price === null ? '' : String(filters.max_price),
        address: filters.address ?? '',
        latitude:
            filters.latitude === null ? '' : formatCoordinate(filters.latitude),
        longitude:
            filters.longitude === null
                ? ''
                : formatCoordinate(filters.longitude),
        radius_km: filters.radius_km === null ? '' : String(filters.radius_km),
    };
}

function toLocationValues(data: CatalogFormData): LocationPickerValues {
    return {
        address: data.address === '' ? null : data.address,
        latitude: data.latitude === '' ? null : data.latitude,
        longitude: data.longitude === '' ? null : data.longitude,
    };
}

function compactQuery(
    data: CatalogFormData,
): Record<string, FormDataConvertible> {
    const query: Record<string, FormDataConvertible> = {};

    for (const [key, value] of Object.entries(data)) {
        const trimmed = value.trim();

        if (trimmed !== '') {
            query[key] = trimmed;
        }
    }

    return query;
}

function KeywordField({
    value,
    error,
    onChange,
}: {
    value: string;
    error: string | undefined;
    onChange: (value: string) => void;
}): ReactElement {
    return (
        <div className="grid gap-2">
            <Label htmlFor="q">Cari produk</Label>
            <Input
                id="q"
                name="q"
                type="search"
                value={value}
                onChange={(event) => {
                    onChange(event.target.value);
                }}
                maxLength={100}
                placeholder="Contoh: beras, bayam, jagung"
                autoComplete="off"
                autoCorrect="off"
                autoCapitalize="none"
                spellCheck={false}
                enterKeyHint="search"
                className="h-12 w-full text-base sm:h-11"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={error ? 'q-error' : undefined}
                data-test="catalog-search-input"
            />
            <InputError id="q-error" message={error} />
        </div>
    );
}

function CategoryField({
    value,
    categories,
    error,
    onChange,
}: {
    value: string;
    categories: CategoryOption[];
    error: string | undefined;
    onChange: (value: string) => void;
}): ReactElement {
    return (
        <div className="grid gap-2">
            <Label htmlFor="category_id">Kategori</Label>
            <select
                id="category_id"
                name="category_id"
                value={value}
                onChange={(event) => {
                    onChange(event.target.value);
                }}
                className="flex h-12 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive sm:h-11"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={error ? 'category_id-error' : undefined}
                data-test="catalog-filter-category"
            >
                <option value="">Semua kategori</option>
                {categories.map((category) => (
                    <option key={category.id} value={category.id}>
                        {category.name}
                    </option>
                ))}
            </select>
            <InputError id="category_id-error" message={error} />
        </div>
    );
}

function PriceField({
    field,
    value,
    error,
    onChange,
}: PriceFieldProps): ReactElement {
    const label =
        field === 'min_price' ? 'Harga minimum (Rp)' : 'Harga maksimum (Rp)';
    const placeholder = field === 'min_price' ? '0' : 'Tanpa batas';
    const errorId = `${field}-error`;

    return (
        <div className="grid gap-2">
            <Label htmlFor={field}>{label}</Label>
            <Input
                id={field}
                name={field}
                type="text"
                inputMode="numeric"
                pattern="[0-9]*"
                maxLength={12}
                value={value}
                onChange={(event) => {
                    onChange(event.target.value);
                }}
                placeholder={placeholder}
                className="h-12 w-full text-base sm:h-11"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={error ? errorId : undefined}
                data-test={
                    field === 'min_price'
                        ? 'catalog-filter-min-price'
                        : 'catalog-filter-max-price'
                }
            />
            <InputError id={errorId} message={error} />
        </div>
    );
}

function RadiusField({
    value,
    error,
    onChange,
}: {
    value: string;
    error: string | undefined;
    onChange: (value: string) => void;
}): ReactElement {
    return (
        <div className="grid content-start gap-2">
            <Label htmlFor="radius_km">Jarak maksimum (km)</Label>
            <Input
                id="radius_km"
                name="radius_km"
                type="text"
                inputMode="numeric"
                pattern="[0-9]*"
                maxLength={3}
                value={value}
                onChange={(event) => {
                    onChange(event.target.value);
                }}
                placeholder="Tanpa batas"
                className="h-12 w-full text-base sm:h-11"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={error ? 'radius_km-error' : 'radius_km-hint'}
                data-test="catalog-filter-radius"
            />
            <p id="radius_km-hint" className="text-xs text-muted-foreground">
                Opsional, 1 sampai 500 km dari lokasi terpilih. Bila tidak ada
                produk dalam radius, produk dari wilayah lain tetap ditampilkan.
            </p>
            <InputError id="radius_km-error" message={error} />
        </div>
    );
}

function FilterFields({
    data,
    categories,
    errors,
    onFieldChange,
    onLocationChange,
}: FilterFieldsProps): ReactElement {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <KeywordField
                value={data.q}
                error={errors.q}
                onChange={(value) => {
                    onFieldChange('q', value);
                }}
            />
            <CategoryField
                value={data.category_id}
                categories={categories}
                error={errors.category_id}
                onChange={(value) => {
                    onFieldChange('category_id', value);
                }}
            />
            <PriceField
                field="min_price"
                value={data.min_price}
                error={errors.min_price}
                onChange={(value) => {
                    onFieldChange('min_price', value);
                }}
            />
            <PriceField
                field="max_price"
                value={data.max_price}
                error={errors.max_price}
                onChange={(value) => {
                    onFieldChange('max_price', value);
                }}
            />
            <RadiusField
                value={data.radius_km}
                error={errors.radius_km}
                onChange={(value) => {
                    onFieldChange('radius_km', value);
                }}
            />
            <div className="sm:col-span-2">
                <LocationPicker
                    addressName="address"
                    addressLabel="Lokasi pencarian"
                    addressPlaceholder="Pilih lokasi untuk mengurutkan produk terdekat"
                    addressHint="Opsional. Produk diurutkan dari lokasi terdekat; produk dari wilayah lain tetap ditampilkan."
                    defaultValues={toLocationValues(data)}
                    errors={errors}
                    onChange={onLocationChange}
                />
            </div>
        </div>
    );
}

function FilterActions({
    processing,
    hasFilters,
}: {
    processing: boolean;
    hasFilters: boolean;
}): ReactElement {
    return (
        <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
            <Button
                type="submit"
                disabled={processing}
                className="h-12 w-full font-semibold sm:h-11 sm:w-auto"
                data-test="catalog-search-button"
            >
                {processing && <Spinner />}
                Terapkan Filter
            </Button>
            {hasFilters && (
                <Button
                    variant="outline"
                    asChild
                    className="h-12 w-full sm:h-11 sm:w-auto"
                >
                    <Link href={index()} data-test="catalog-clear-search">
                        Reset pencarian &amp; filter
                    </Link>
                </Button>
            )}
        </div>
    );
}

export function CatalogFilterForm({
    q,
    filters,
    categories,
    hasFilters,
}: CatalogFilterFormProps): ReactElement {
    const form = useForm<CatalogFormData>(formDataFromFilters(q, filters));
    const page = usePage();
    form.transform(compactQuery);
    const errors: FilterErrors = {
        ...page.props.errors,
        ...form.errors,
    };

    function handleLocationChange(values: LocationPickerValues): void {
        form.setData((current) => ({
            ...current,
            address: values.address ?? '',
            latitude: values.latitude ?? '',
            longitude: values.longitude ?? '',
        }));
    }

    function handleSubmit(event: SubmitEvent<HTMLFormElement>): void {
        event.preventDefault();
        form.get(index.url(), { preserveScroll: true });
    }

    return (
        <search aria-label="Pencarian dan filter produk">
            <form
                onSubmit={handleSubmit}
                action={index.url()}
                method="get"
                className="space-y-4 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5"
                data-test="catalog-search-form"
            >
                <FilterFields
                    data={form.data}
                    categories={categories}
                    errors={errors}
                    onFieldChange={(field, value) => {
                        form.setData(field, value);
                    }}
                    onLocationChange={handleLocationChange}
                />
                <FilterActions
                    processing={form.processing}
                    hasFilters={hasFilters}
                />
            </form>
        </search>
    );
}
