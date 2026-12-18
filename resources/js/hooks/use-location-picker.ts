import { useState } from 'react';
import type { MapViewport } from '@/components/ui/map';
import { useLocationSearch } from '@/hooks/use-location-search';
import type { LocationSearchState } from '@/hooks/use-location-search';
import { useReverseGeocoding } from '@/hooks/use-reverse-geocoding';
import type { AddressLookupState } from '@/hooks/use-reverse-geocoding';
import type { LocationResult } from '@/lib/location-api';

export type LocationPickerValues = {
    address: string | null;
    latitude: string | null;
    longitude: string | null;
};

type CoordinatePair = {
    latitude: number;
    longitude: number;
};

export type LocationPickerState = {
    address: string;
    latitude: string;
    longitude: string;
    focusPoint: CoordinatePair | null;
    coordinateError: string | null;
    searchState: LocationSearchState;
    addressLookup: AddressLookupState;
    viewport: MapViewport;
    onViewportChange: (viewport: MapViewport) => void;
    selectResult: (result: LocationResult) => void;
    selectPoint: (lat: number, lon: number) => void;
    updateAddress: (value: string) => void;
    updateLatitude: (value: string) => void;
    updateLongitude: (value: string) => void;
};

const DEFAULT_CENTER: [number, number] = [110.4203, -6.9932];
const DEFAULT_ZOOM = 9;
const FOCUSED_ZOOM = 14;

function parseCoordinates(
    latitude: string,
    longitude: string,
): CoordinatePair | null {
    const trimmedLatitude = latitude.trim();
    const trimmedLongitude = longitude.trim();
    const parsedLatitude = Number(trimmedLatitude);
    const parsedLongitude = Number(trimmedLongitude);

    if (trimmedLatitude === '' || trimmedLongitude === '') {
        return null;
    }

    if (!Number.isFinite(parsedLatitude) || !Number.isFinite(parsedLongitude)) {
        return null;
    }

    if (
        parsedLatitude < -90 ||
        parsedLatitude > 90 ||
        parsedLongitude < -180 ||
        parsedLongitude > 180
    ) {
        return null;
    }

    return { latitude: parsedLatitude, longitude: parsedLongitude };
}

function coordinateInputError(
    latitude: string,
    longitude: string,
): string | null {
    const hasLatitude = latitude.trim() !== '';
    const hasLongitude = longitude.trim() !== '';

    if (hasLatitude !== hasLongitude) {
        return 'Isi lintang dan bujur sekaligus, atau kosongkan keduanya.';
    }

    if (!hasLatitude && !hasLongitude) {
        return null;
    }

    return parseCoordinates(latitude, longitude) === null
        ? 'Lintang harus -90 sampai 90 dan bujur -180 sampai 180. Gunakan titik untuk desimal.'
        : null;
}

export function formatCoordinate(value: number): string {
    return value.toFixed(7);
}

function createInitialViewport(
    defaultValues: LocationPickerValues,
): MapViewport {
    const initial = parseCoordinates(
        defaultValues.latitude ?? '',
        defaultValues.longitude ?? '',
    );

    return {
        center: initial
            ? [initial.longitude, initial.latitude]
            : DEFAULT_CENTER,
        zoom: initial ? FOCUSED_ZOOM : DEFAULT_ZOOM,
        bearing: 0,
        pitch: 0,
    };
}

export function useLocationPicker(
    defaultValues: LocationPickerValues,
): LocationPickerState {
    const [latitude, setLatitude] = useState(defaultValues.latitude ?? '');
    const [longitude, setLongitude] = useState(defaultValues.longitude ?? '');
    const [viewport, setViewport] = useState<MapViewport>(() =>
        createInitialViewport(defaultValues),
    );
    const focusPoint = parseCoordinates(latitude, longitude);
    const coordinateError = coordinateInputError(latitude, longitude);
    const search = useLocationSearch(focusPoint, defaultValues.address ?? '');
    const reverse = useReverseGeocoding();

    function selectResult(result: LocationResult): void {
        reverse.markSuccess();
        search.setExternalValue(result.label);
        setLatitude(formatCoordinate(result.latitude));
        setLongitude(formatCoordinate(result.longitude));
        setViewport((previous) => ({
            ...previous,
            center: [result.longitude, result.latitude],
            zoom: FOCUSED_ZOOM,
        }));
    }

    function selectPoint(lat: number, lon: number): void {
        setLatitude(formatCoordinate(lat));
        setLongitude(formatCoordinate(lon));
        void reverse.lookup(lat, lon).then((label) => {
            if (label !== null) {
                search.setExternalValue(label);
            }
        });
    }

    function updateCoordinates(
        nextLatitude: string,
        nextLongitude: string,
    ): void {
        setLatitude(nextLatitude);
        setLongitude(nextLongitude);

        const nextPoint = parseCoordinates(nextLatitude, nextLongitude);

        if (nextPoint !== null) {
            setViewport((previous) => ({
                ...previous,
                center: [nextPoint.longitude, nextPoint.latitude],
                zoom: FOCUSED_ZOOM,
            }));
        }
    }

    function updateLatitude(value: string): void {
        updateCoordinates(value, longitude);
    }

    function updateLongitude(value: string): void {
        updateCoordinates(latitude, value);
    }

    function updateAddress(value: string): void {
        reverse.cancel();
        search.updateQuery(value);
    }

    return {
        address: search.query,
        latitude,
        longitude,
        focusPoint,
        coordinateError,
        searchState: search.state,
        addressLookup: reverse.state,
        viewport,
        onViewportChange: setViewport,
        selectResult,
        selectPoint,
        updateAddress,
        updateLatitude,
        updateLongitude,
    };
}
