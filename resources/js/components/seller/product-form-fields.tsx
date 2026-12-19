import type { ReactElement } from 'react';
import InputError from '@/components/input-error';
import { LocationPicker } from '@/components/location/location-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { CategoryOption } from '@/types';

type ProductFormValues = {
    name: string;
    description: string;
    category_id: string;
    price: string;
    unit: string;
    stock: string;
    location: string;
    latitude: string | null;
    longitude: string | null;
};

type ProductFormFieldsProps = {
    defaultValues: ProductFormValues;
    categories: CategoryOption[];
    errors: Record<string, string | undefined>;
} & ({ mode: 'create' } | { mode: 'edit'; imageUrl: string | null });

type FieldProps = {
    error: string | undefined;
};

function describedBy(
    id: string,
    hint: string | undefined,
    error: string | undefined,
): string | undefined {
    return (
        [hint ? `${id}-hint` : null, error ? `${id}-error` : null]
            .filter((value): value is string => value !== null)
            .join(' ') || undefined
    );
}

function ProductNameField({
    defaultValue,
    error,
}: FieldProps & { defaultValue: string }) {
    return (
        <div className="grid gap-2">
            <Label htmlFor="name">
                Nama produk
                <span aria-hidden="true" className="ml-1 text-destructive">
                    *
                </span>
            </Label>
            <Input
                id="name"
                name="name"
                type="text"
                className="block h-12 w-full text-base sm:h-11"
                defaultValue={defaultValue}
                required
                maxLength={255}
                placeholder="Contoh: Bayam Segar"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={describedBy('name', undefined, error)}
                data-test="product-name"
            />
            <InputError id="name-error" className="mt-2" message={error} />
        </div>
    );
}

function categoryLabel(category: CategoryOption): string {
    return category.status === 'inactive'
        ? `${category.name} (nonaktif)`
        : category.name;
}

function ProductCategoryField({
    defaultValue,
    categories,
    error,
}: FieldProps & { defaultValue: string; categories: CategoryOption[] }) {
    const hint = 'Pilih kategori yang paling sesuai untuk produk ini.';

    return (
        <div className="grid gap-2">
            <Label htmlFor="category_id">
                Kategori
                <span aria-hidden="true" className="ml-1 text-destructive">
                    *
                </span>
            </Label>
            <p id="category_id-hint" className="text-sm text-muted-foreground">
                {hint}
            </p>
            <select
                id="category_id"
                name="category_id"
                defaultValue={defaultValue}
                required
                className="flex h-12 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive sm:h-11"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={describedBy('category_id', hint, error)}
                data-test="product-category"
            >
                <option value="">Pilih kategori</option>
                {categories.map((category) => (
                    <option key={category.id} value={category.id}>
                        {categoryLabel(category)}
                    </option>
                ))}
            </select>
            <InputError
                id="category_id-error"
                className="mt-2"
                message={error}
            />
        </div>
    );
}

function ProductDescriptionField({
    defaultValue,
    error,
}: FieldProps & { defaultValue: string }) {
    const hint =
        'Opsional, maksimal 1000 karakter. Jelaskan kondisi dan keunggulan produk.';

    return (
        <div className="grid gap-2">
            <Label htmlFor="description">Deskripsi produk</Label>
            <p id="description-hint" className="text-sm text-muted-foreground">
                {hint}
            </p>
            <textarea
                id="description"
                name="description"
                rows={4}
                maxLength={1000}
                defaultValue={defaultValue}
                placeholder="Contoh: Dipanen setiap pagi, daun masih segar."
                className="flex min-h-28 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none selection:bg-primary selection:text-primary-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive sm:min-h-24"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={describedBy('description', hint, error)}
                data-test="product-description"
            />
            <InputError
                id="description-error"
                className="mt-2"
                message={error}
            />
        </div>
    );
}

function ProductPriceField({
    defaultValue,
    error,
}: FieldProps & { defaultValue: string }) {
    const hint = 'Isi angka tanpa titik atau koma.';

    return (
        <div className="grid gap-2">
            <Label htmlFor="price">
                Harga (Rp)
                <span aria-hidden="true" className="ml-1 text-destructive">
                    *
                </span>
            </Label>
            <p id="price-hint" className="text-sm text-muted-foreground">
                {hint}
            </p>
            <Input
                id="price"
                name="price"
                type="text"
                inputMode="numeric"
                pattern="[0-9]+"
                className="block h-12 w-full text-base sm:h-11"
                defaultValue={defaultValue}
                required
                maxLength={12}
                placeholder="5000"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={describedBy('price', hint, error)}
                data-test="product-price"
            />
            <InputError id="price-error" className="mt-2" message={error} />
        </div>
    );
}

function ProductUnitField({
    defaultValue,
    error,
}: FieldProps & { defaultValue: string }) {
    const hint = 'Contoh: kg, ikat, karung.';

    return (
        <div className="grid gap-2">
            <Label htmlFor="unit">
                Satuan
                <span aria-hidden="true" className="ml-1 text-destructive">
                    *
                </span>
            </Label>
            <p id="unit-hint" className="text-sm text-muted-foreground">
                {hint}
            </p>
            <Input
                id="unit"
                name="unit"
                type="text"
                className="block h-12 w-full text-base sm:h-11"
                defaultValue={defaultValue}
                required
                maxLength={50}
                placeholder="kg"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={describedBy('unit', hint, error)}
                data-test="product-unit"
            />
            <InputError id="unit-error" className="mt-2" message={error} />
        </div>
    );
}

function ProductStockField({
    defaultValue,
    error,
}: FieldProps & { defaultValue: string }) {
    const hint =
        'Isi 0 jika stok sedang habis. Produk dengan stok 0 tidak dapat dipesan.';

    return (
        <div className="grid gap-2">
            <Label htmlFor="stock">
                Stok
                <span aria-hidden="true" className="ml-1 text-destructive">
                    *
                </span>
            </Label>
            <p id="stock-hint" className="text-sm text-muted-foreground">
                {hint}
            </p>
            <Input
                id="stock"
                name="stock"
                type="text"
                inputMode="numeric"
                pattern="[0-9]+"
                className="block h-11 w-full max-w-xs text-base sm:max-w-none"
                defaultValue={defaultValue}
                required
                maxLength={10}
                placeholder="12"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={describedBy('stock', hint, error)}
                data-test="product-stock"
            />
            <InputError id="stock-error" className="mt-2" message={error} />
        </div>
    );
}

function ProductImageField(
    props: FieldProps &
        ({ mode: 'create' } | { mode: 'edit'; imageUrl: string | null }),
) {
    const { error } = props;
    const isEdit = props.mode === 'edit';
    const hint = isEdit
        ? 'Format JPG, PNG, atau WebP. Maksimal 2 MB. Biarkan kosong jika tidak mengganti foto.'
        : 'Format JPG, PNG, atau WebP. Maksimal 2 MB.';

    return (
        <div className="grid gap-2">
            <Label htmlFor="image">
                Foto produk
                {!isEdit && (
                    <span aria-hidden="true" className="ml-1 text-destructive">
                        *
                    </span>
                )}
            </Label>
            <p id="image-hint" className="text-sm text-muted-foreground">
                {hint}
            </p>
            {props.mode === 'edit' && props.imageUrl !== null && (
                <img
                    src={props.imageUrl}
                    alt="Foto produk saat ini"
                    width={320}
                    height={240}
                    loading="lazy"
                    className="h-40 w-full max-w-full rounded-lg border border-border object-cover sm:max-w-xs"
                    data-test="current-product-image"
                />
            )}
            <Input
                id="image"
                name="image"
                type="file"
                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                required={!isEdit}
                className="block h-12 w-full text-base file:mr-3 file:rounded-md file:border-0 file:bg-secondary file:px-3 file:py-1 file:text-sm file:font-medium file:text-secondary-foreground sm:h-11"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={describedBy('image', hint, error)}
                data-test="product-image"
            />
            <InputError id="image-error" className="mt-2" message={error} />
        </div>
    );
}

function ProductLocationField({
    defaultValues,
    errors,
}: {
    defaultValues: ProductFormValues;
    errors: Record<string, string | undefined>;
}) {
    return (
        <LocationPicker
            addressName="location"
            addressLabel="Lokasi produk"
            addressRequired
            addressPlaceholder="Kota atau alamat lokasi produk"
            defaultValues={{
                address: defaultValues.location,
                latitude: defaultValues.latitude,
                longitude: defaultValues.longitude,
            }}
            errors={errors}
        />
    );
}

export function ProductFormFields(props: ProductFormFieldsProps): ReactElement {
    const { defaultValues, categories, errors } = props;

    return (
        <>
            <ProductNameField
                defaultValue={defaultValues.name}
                error={errors['name']}
            />
            <ProductCategoryField
                defaultValue={defaultValues.category_id}
                categories={categories}
                error={errors['category_id']}
            />
            <ProductDescriptionField
                defaultValue={defaultValues.description}
                error={errors['description']}
            />
            <div className="grid gap-4 sm:grid-cols-2">
                <ProductPriceField
                    defaultValue={defaultValues.price}
                    error={errors['price']}
                />
                <ProductUnitField
                    defaultValue={defaultValues.unit}
                    error={errors['unit']}
                />
            </div>
            <ProductStockField
                defaultValue={defaultValues.stock}
                error={errors['stock']}
            />
            {props.mode === 'create' ? (
                <ProductImageField mode="create" error={errors['image']} />
            ) : (
                <ProductImageField
                    mode="edit"
                    imageUrl={props.imageUrl}
                    error={errors['image']}
                />
            )}
            <ProductLocationField
                defaultValues={defaultValues}
                errors={errors}
            />
        </>
    );
}
