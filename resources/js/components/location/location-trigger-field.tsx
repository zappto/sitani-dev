import type { ReactElement } from 'react';
import { MapPin } from 'lucide-react';
import InputError from '@/components/input-error';
import { cn } from '@/lib/utils';

type LocationTriggerFieldProps = {
    addressName: 'address' | 'location';
    label: string;
    required: boolean;
    placeholder?: string;
    hint?: string;
    value: string;
    hasPoint: boolean;
    error: string | undefined;
    describedBy: string | undefined;
    labelId: string;
    valueId: string;
    onOpen: () => void;
    onClear: () => void;
};

export function LocationTriggerField({
    addressName,
    label,
    required,
    placeholder,
    hint,
    value,
    hasPoint,
    error,
    describedBy,
    labelId,
    valueId,
    onOpen,
    onClear,
}: LocationTriggerFieldProps): ReactElement {
    const hasAddress = value.trim() !== '';

    return (
        <div className="grid gap-2">
            <span id={labelId} className="text-sm leading-none font-medium">
                {label}
                {required && (
                    <span aria-hidden="true" className="ml-1 text-destructive">
                        *
                    </span>
                )}
            </span>

            {hint && (
                <p
                    id={`${addressName}-hint`}
                    className="text-sm text-muted-foreground"
                >
                    {hint}
                </p>
            )}

            <button
                type="button"
                id={`${addressName}-trigger`}
                data-test="location-trigger"
                aria-haspopup="dialog"
                aria-labelledby={`${labelId} ${valueId}`}
                aria-describedby={describedBy}
                aria-invalid={error !== undefined}
                onClick={onOpen}
                className={cn(
                    'flex min-h-12 w-full cursor-pointer items-center justify-between gap-3 rounded-lg border border-input bg-background px-3 py-2 text-left text-base shadow-xs transition-colors hover:bg-muted focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                    error && 'border-destructive',
                )}
            >
                <span className="min-w-0 flex-1">
                    <span
                        id={valueId}
                        className={cn(
                            'block break-words',
                            hasAddress
                                ? 'text-foreground'
                                : 'text-muted-foreground',
                        )}
                    >
                        {hasAddress
                            ? value
                            : (placeholder ?? 'Pilih lokasi di peta')}
                    </span>
                    {hasPoint && (
                        <span className="mt-0.5 block text-xs text-muted-foreground">
                            Lokasi ditetapkan
                        </span>
                    )}
                </span>
                <MapPin
                    className="size-5 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
            </button>

            <InputError
                id={`${addressName}-error`}
                className="mt-2"
                message={error}
            />

            {!required && hasAddress && (
                <button
                    type="button"
                    onClick={onClear}
                    data-test="location-clear-button"
                    className="inline-flex min-h-11 w-fit cursor-pointer items-center rounded-md px-1 text-sm font-medium text-destructive underline underline-offset-4 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    Hapus lokasi
                </button>
            )}
        </div>
    );
}
