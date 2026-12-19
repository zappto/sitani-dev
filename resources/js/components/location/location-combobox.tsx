import type { ReactElement } from 'react';
import { useState } from 'react';
import type {
    Dispatch,
    FocusEvent,
    KeyboardEvent,
    SetStateAction,
} from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { LocationSearchState } from '@/hooks/use-location-search';
import type { LocationResult } from '@/lib/location-api';

type LocationComboboxProps = {
    id: string;
    label: string;
    required: boolean;
    placeholder?: string;
    hint: string;
    value: string;
    error: string | undefined;
    state: LocationSearchState;
    onChange: (value: string) => void;
    onSelect: (result: LocationResult) => void;
};

type SuggestionPanelProps = {
    id: string;
    state: LocationSearchState;
    results: LocationResult[];
    activeIndex: number;
    onSelect: (result: LocationResult) => void;
};

function LocationSuggestionPanel({
    id,
    state,
    results,
    activeIndex,
    onSelect,
}: SuggestionPanelProps) {
    return (
        <div
            id={`${id}-suggestions`}
            className="absolute z-20 mt-1 w-full overflow-hidden rounded-lg border border-border bg-popover shadow-md"
        >
            {state.status === 'loading' && (
                <p
                    role="status"
                    className="px-3 py-2 text-sm text-muted-foreground"
                >
                    Mencari alamat...
                </p>
            )}
            {state.status === 'error' && (
                <p role="status" className="px-3 py-2 text-sm text-destructive">
                    {state.message}
                </p>
            )}
            {state.status === 'success' && results.length === 0 && (
                <p
                    role="status"
                    className="px-3 py-2 text-sm text-muted-foreground"
                >
                    Alamat tidak ditemukan. Coba kata kunci lain atau pilih
                    titik di peta.
                </p>
            )}
            {state.status === 'success' && results.length > 0 && (
                <ul
                    role="listbox"
                    aria-label="Saran lokasi"
                    className="max-h-64 overflow-auto"
                >
                    {results.map((result, index) => (
                        <li
                            key={`${result.label}-${String(result.latitude)}-${String(result.longitude)}`}
                            role="presentation"
                        >
                            <button
                                type="button"
                                id={`${id}-option-${String(index)}`}
                                role="option"
                                aria-selected={index === activeIndex}
                                onMouseDown={(event) => {
                                    event.preventDefault();
                                }}
                                onClick={() => {
                                    onSelect(result);
                                }}
                                className="flex min-h-11 w-full cursor-pointer items-center px-3 py-2 text-left text-sm hover:bg-muted focus-visible:bg-muted focus-visible:outline-none aria-selected:bg-muted"
                                data-test="location-suggestion"
                            >
                                {result.label}
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

function nextActiveIndex(current: number, length: number): number {
    if (length === 0) {
        return -1;
    }

    return current < 0 || current >= length - 1 ? 0 : current + 1;
}

function previousActiveIndex(current: number, length: number): number {
    if (length === 0) {
        return -1;
    }

    return current <= 0 || current >= length ? length - 1 : current - 1;
}

type ComboboxControlProps = {
    id: string;
    value: string;
    required: boolean;
    placeholder?: string;
    error: string | undefined;
    state: LocationSearchState;
    results: LocationResult[];
    isOpen: boolean;
    activeIndex: number;
    activeId: string | undefined;
    describedBy: string | undefined;
    onChange: (value: string) => void;
    onFocus: () => void;
    onBlur: (event: FocusEvent<HTMLDivElement>) => void;
    onKeyDown: (event: KeyboardEvent<HTMLInputElement>) => void;
    onSelect: (result: LocationResult) => void;
};

function LocationComboboxControl({
    id,
    value,
    required,
    placeholder,
    error,
    state,
    results,
    isOpen,
    activeIndex,
    activeId,
    describedBy,
    onChange,
    onFocus,
    onBlur,
    onKeyDown,
    onSelect,
}: ComboboxControlProps) {
    const showPanel =
        isOpen && value.trim().length >= 3 && state.status !== 'idle';

    return (
        <div className="relative" onBlur={onBlur}>
            <Input
                id={id}
                name={id}
                value={value}
                onChange={(event) => {
                    onChange(event.target.value);
                }}
                onFocus={onFocus}
                onKeyDown={onKeyDown}
                required={required}
                autoComplete="off"
                placeholder={placeholder}
                maxLength={255}
                role="combobox"
                aria-expanded={showPanel}
                aria-controls={`${id}-suggestions`}
                aria-autocomplete="list"
                aria-activedescendant={activeId}
                aria-invalid={error ? 'true' : undefined}
                aria-describedby={describedBy}
                className="h-12 w-full text-base"
                data-test="location-combobox-input"
            />
            {showPanel && (
                <LocationSuggestionPanel
                    id={id}
                    state={state}
                    results={results}
                    activeIndex={activeIndex}
                    onSelect={onSelect}
                />
            )}
        </div>
    );
}

type ComboboxKeyboardOptions = {
    results: LocationResult[];
    safeIndex: number;
    selectResult: (result: LocationResult) => void;
    setIsOpen: Dispatch<SetStateAction<boolean>>;
    setActiveIndex: Dispatch<SetStateAction<number>>;
};

function useComboboxKeyboard({
    results,
    safeIndex,
    selectResult,
    setIsOpen,
    setActiveIndex,
}: ComboboxKeyboardOptions) {
    return function handleKeyDown(
        event: KeyboardEvent<HTMLInputElement>,
    ): void {
        if (event.key === 'Escape') {
            setIsOpen(false);
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setIsOpen(true);
            setActiveIndex((current) =>
                nextActiveIndex(current, results.length),
            );
            return;
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            setIsOpen(true);
            setActiveIndex((current) =>
                previousActiveIndex(current, results.length),
            );
            return;
        }

        if (event.key === 'Enter') {
            event.preventDefault();
            const target = safeIndex >= 0 ? results[safeIndex] : results[0];

            if (target !== undefined) {
                selectResult(target);
            }
        }
    };
}

export function LocationCombobox({
    id,
    label,
    required,
    placeholder,
    hint,
    value,
    error,
    state,
    onChange,
    onSelect,
}: LocationComboboxProps): ReactElement {
    const [isOpen, setIsOpen] = useState(false);
    const [activeIndex, setActiveIndex] = useState(-1);
    const results = state.status === 'success' ? state.results : [];
    const safeIndex =
        activeIndex >= 0 && activeIndex < results.length ? activeIndex : -1;
    const activeId =
        safeIndex >= 0 ? `${id}-option-${String(safeIndex)}` : undefined;
    const describedBy =
        [`${id}-hint`, error ? `${id}-error` : null]
            .filter((item): item is string => item !== null)
            .join(' ') || undefined;

    function handleSelect(result: LocationResult): void {
        onSelect(result);
        setIsOpen(false);
        setActiveIndex(-1);
    }

    const handleKeyDown = useComboboxKeyboard({
        results,
        safeIndex,
        selectResult: handleSelect,
        setIsOpen,
        setActiveIndex,
    });

    function handleBlur(event: FocusEvent<HTMLDivElement>): void {
        if (
            event.relatedTarget instanceof Node &&
            event.currentTarget.contains(event.relatedTarget)
        ) {
            return;
        }

        setIsOpen(false);
    }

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
            <p id={`${id}-hint`} className="text-sm text-muted-foreground">
                {hint}
            </p>
            <LocationComboboxControl
                id={id}
                value={value}
                required={required}
                placeholder={placeholder}
                error={error}
                state={state}
                results={results}
                isOpen={isOpen}
                activeIndex={safeIndex}
                activeId={activeId}
                describedBy={describedBy}
                onChange={(nextValue) => {
                    onChange(nextValue);
                    setIsOpen(true);
                    setActiveIndex(-1);
                }}
                onFocus={() => {
                    setIsOpen(true);
                }}
                onBlur={handleBlur}
                onKeyDown={handleKeyDown}
                onSelect={handleSelect}
            />
            <InputError id={`${id}-error`} className="mt-2" message={error} />
        </div>
    );
}
