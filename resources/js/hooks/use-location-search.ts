import { useEffect, useEffectEvent, useRef, useState } from 'react';
import { searchLocations } from '@/lib/location-api';
import type { CoordinateBias, LocationResult } from '@/lib/location-api';

export type LocationSearchState =
    | { status: 'idle' }
    | { status: 'loading' }
    | { status: 'success'; results: LocationResult[] }
    | { status: 'error'; message: string };

const SEARCH_ERROR =
    'Pencarian lokasi gagal. Coba lagi atau pilih titik di peta.';
const IDLE_STATE: LocationSearchState = { status: 'idle' };
const LOADING_STATE: LocationSearchState = { status: 'loading' };
const DEBOUNCE_MS = 400;
const MIN_QUERY_LENGTH = 3;

async function requestSearch(
    query: string,
    bias: CoordinateBias | null,
    controller: AbortController,
): Promise<LocationSearchState | null> {
    try {
        const results = await searchLocations(query, bias, controller.signal);

        return controller.signal.aborted
            ? null
            : { status: 'success', results };
    } catch {
        return controller.signal.aborted
            ? null
            : { status: 'error', message: SEARCH_ERROR };
    }
}

export function useLocationSearch(
    bias: CoordinateBias | null,
    initialQuery: string,
): {
    query: string;
    state: LocationSearchState;
    updateQuery: (value: string) => void;
    setExternalValue: (label: string) => void;
} {
    const [query, setQuery] = useState(initialQuery);
    const [state, setState] = useState<LocationSearchState>(IDLE_STATE);
    const abortRef = useRef<AbortController | null>(null);
    const skipNextSearchRef = useRef(true);
    const searchWithLatestBias = useEffectEvent(
        (trimmed: string, controller: AbortController) =>
            requestSearch(trimmed, bias, controller),
    );

    useEffect(() => {
        if (skipNextSearchRef.current) {
            skipNextSearchRef.current = false;
            return;
        }

        const trimmed = query.trim();

        if (trimmed.length < MIN_QUERY_LENGTH) {
            return;
        }

        abortRef.current?.abort();
        const controller = new AbortController();
        abortRef.current = controller;
        const timer = window.setTimeout(() => {
            setState(LOADING_STATE);
            void searchWithLatestBias(trimmed, controller).then((next) => {
                if (next !== null && !controller.signal.aborted) {
                    setState(next);
                }
            });
        }, DEBOUNCE_MS);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [query]);

    useEffect(
        () => () => {
            abortRef.current?.abort();
        },
        [],
    );

    function updateQuery(value: string): void {
        skipNextSearchRef.current = false;
        setQuery(value);

        if (value.trim().length < MIN_QUERY_LENGTH) {
            setState(IDLE_STATE);
        }
    }

    function setExternalValue(label: string): void {
        abortRef.current?.abort();
        setState(IDLE_STATE);
        skipNextSearchRef.current = true;
        setQuery(label);
    }

    return {
        query,
        state,
        updateQuery,
        setExternalValue,
    };
}
