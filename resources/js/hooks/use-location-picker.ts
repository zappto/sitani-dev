import { useState } from 'react';
import type { MapViewport } from '@/components/ui/map';
import { useLocationSearch } from '@/hooks/use-location-search';
import { useReverseGeocoding } from '@/hooks/use-reverse-geocoding';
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

const DEFAULT_CENTER: [number, number] = [110.4203, -6.9932];
const DEFAULT_ZOOM = 9;
const FOCUSED_ZOOM = 14;

function parseCoordinates(
    latitude: string,
    longitude: string,
): CoordinatePair | null {
    const parsedLatitude = Number(latitude);
    const parsedLongitude = Number(longitude);

    if (latitude.trim() === '' || longitude.trim() === '') {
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

function formatCoordinate(value: number): string {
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

export function useLocationPicker(defaultValues: LocationPickerValues) {
    const [latitude, setLatitude] = useState(defaultValues.latitude ?? '');
    const [longitude, setLongitude] = useState(defaultValues.longitude ?? '');
    const [viewport, setViewport] = useState<MapViewport>(() =>
        createInitialViewport(defaultValues),
    );
    const focusPoint = parseCoordinates(latitude, longitude);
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
        search.setExternalValue('');
        void reverse.lookup(lat, lon).then((label) => {
            if (label !== null) {
                search.setExternalValue(label);
            }
        });
    }

    function updateAddress(value: string): void {
        reverse.cancel();
        search.updateQuery(value);
        setLatitude('');
        setLongitude('');
    }

    return {
        address: search.query,
        latitude,
        longitude,
        focusPoint,
        searchState: search.state,
        addressLookup: reverse.state,
        viewport,
        onViewportChange: setViewport,
        selectResult,
        selectPoint,
        updateAddress,
    };
}
