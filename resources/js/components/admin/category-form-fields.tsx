import type { ReactElement } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { CategoryStatus } from '@/types';

type CategoryFormValues = {
    name: string;
    description: string | null;
};

type CategoryFormFieldsProps = {
    defaultValues: CategoryFormValues;
    errors: Record<string, string | undefined>;
} & ({ mode: 'create' } | { mode: 'edit'; status: CategoryStatus });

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

function CategoryNameField({
    defaultValue,
    error,
}: {
    defaultValue: string;
    error: string | undefined;
}) {
    const hint = 'Maksimal 100 karakter dan unik.';

    return (
        <div className="grid gap-2">
            <Label htmlFor="name">
                Nama kategori
                <span aria-hidden="true" className="ml-1 text-destructive">
                    *
                </span>
            </Label>
            <p id="name-hint" className="text-sm text-muted-foreground">
                {hint}
            </p>
            <Input
                id="name"
                name="name"
                type="text"
                className="block h-12 w-full text-base sm:h-11"
                defaultValue={defaultValue}
                required
                autoComplete="off"
                maxLength={100}
                placeholder="Contoh: Sayuran"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={describedBy('name', hint, error)}
            />
            <InputError id="name-error" className="mt-2" message={error} />
        </div>
    );
}

function CategoryDescriptionField({
    defaultValue,
    error,
}: {
    defaultValue: string | null;
    error: string | undefined;
}) {
    const hint = 'Opsional, maksimal 500 karakter.';

    return (
        <div className="grid gap-2">
            <Label htmlFor="description">Deskripsi kategori</Label>
            <p id="description-hint" className="text-sm text-muted-foreground">
                {hint}
            </p>
            <textarea
                id="description"
                name="description"
                rows={4}
                maxLength={500}
                defaultValue={defaultValue ?? ''}
                placeholder="Jelaskan produk yang termasuk kategori ini."
                className="flex min-h-28 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none selection:bg-primary selection:text-primary-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive sm:min-h-24"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={describedBy('description', hint, error)}
            />
            <InputError
                id="description-error"
                className="mt-2"
                message={error}
            />
        </div>
    );
}

function CategoryStatusField({
    status,
    error,
}: {
    status: CategoryStatus;
    error: string | undefined;
}) {
    const hint = 'Kategori nonaktif tidak dapat dipilih untuk produk baru.';

    return (
        <div className="grid gap-2">
            <Label htmlFor="status">
                Status kategori
                <span aria-hidden="true" className="ml-1 text-destructive">
                    *
                </span>
            </Label>
            <p id="status-hint" className="text-sm text-muted-foreground">
                {hint}
            </p>
            <select
                id="status"
                name="status"
                defaultValue={status}
                required
                className="flex h-12 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive sm:h-11"
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={describedBy('status', hint, error)}
            >
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </select>
            <InputError id="status-error" className="mt-2" message={error} />
        </div>
    );
}

export function CategoryFormFields(
    props: CategoryFormFieldsProps,
): ReactElement {
    const { defaultValues, errors } = props;

    return (
        <>
            <CategoryNameField
                defaultValue={defaultValues.name}
                error={errors['name']}
            />
            <CategoryDescriptionField
                defaultValue={defaultValues.description}
                error={errors['description']}
            />
            {props.mode === 'edit' && (
                <CategoryStatusField
                    status={props.status}
                    error={errors['status']}
                />
            )}
        </>
    );
}
