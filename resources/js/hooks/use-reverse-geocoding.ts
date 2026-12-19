import { useEffect, useRef, useState } from 'react';
import { reverseGeocode } from '@/lib/location-api';

export type AddressLookupState =
    | { status: 'idle' }
    | { status: 'loading' }
    | { status: 'success' }
    | { status: 'error'; message: string };

type ReverseOutcome = {
    label: string | null;
    state: AddressLookupState;
};

const IDLE_STATE: AddressLookupState = { status: 'idle' };
const LOADING_STATE: AddressLookupState = { status: 'loading' };
const SUCCESS_STATE: AddressLookupState = { status: 'success' };
const REVERSE_EMPTY =
    'Alamat tidak ditemukan otomatis. Silakan isi alamat manual.';
const REVERSE_ERROR =
    'Alamat tidak dapat diambil otomatis. Silakan isi alamat manual.';

async function requestReverse(
    latitude: number,
    longitude: number,
    controller: AbortController,
): Promise<ReverseOutcome | null> {
    try {
        const result = await reverseGeocode(
            latitude,
            longitude,
            controller.signal,
        );

        if (controller.signal.aborted) {
            return null;
        }

        if (result === null) {
            return {
                label: null,
                state: { status: 'error', message: REVERSE_EMPTY },
            };
        }

        return {
            label: result.label,
            state: SUCCESS_STATE,
        };
    } catch {
        return controller.signal.aborted
            ? null
            : {
                  label: null,
                  state: { status: 'error', message: REVERSE_ERROR },
              };
    }
}

export function useReverseGeocoding(): {
    state: AddressLookupState;
    lookup: (latitude: number, longitude: number) => Promise<string | null>;
    cancel: () => void;
    markSuccess: () => void;
} {
    const [state, setState] = useState<AddressLookupState>(IDLE_STATE);
    const abortRef = useRef<AbortController | null>(null);

    useEffect(
        () => () => {
            abortRef.current?.abort();
        },
        [],
    );

    async function lookup(
        latitude: number,
        longitude: number,
    ): Promise<string | null> {
        abortRef.current?.abort();
        const controller = new AbortController();
        abortRef.current = controller;
        setState(LOADING_STATE);
        const outcome = await requestReverse(latitude, longitude, controller);

        if (outcome === null) {
            return null;
        }

        setState(outcome.state);

        return outcome.label;
    }

    function cancel(): void {
        abortRef.current?.abort();
        setState(IDLE_STATE);
    }

    function markSuccess(): void {
        abortRef.current?.abort();
        setState(SUCCESS_STATE);
    }

    return {
        state,
        lookup,
        cancel,
        markSuccess,
    };
}
