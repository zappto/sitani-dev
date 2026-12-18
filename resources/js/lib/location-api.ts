export type LocationResult = {
    label: string;
    latitude: number;
    longitude: number;
};

export type CoordinateBias = {
    latitude: number;
    longitude: number;
};

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null;
}

function isFiniteInRange(
    value: unknown,
    min: number,
    max: number,
): value is number {
    return (
        typeof value === 'number' &&
        Number.isFinite(value) &&
        value >= min &&
        value <= max
    );
}

function parseLocationResult(value: unknown): LocationResult | null {
    if (!isRecord(value)) {
        return null;
    }

    const label = value['label'];
    const latitude = value['latitude'];
    const longitude = value['longitude'];

    if (typeof label !== 'string' || label.trim() === '') {
        return null;
    }

    if (
        !isFiniteInRange(latitude, -90, 90) ||
        !isFiniteInRange(longitude, -180, 180)
    ) {
        return null;
    }

    return {
        label: label.trim(),
        latitude,
        longitude,
    };
}

export async function searchLocations(
    query: string,
    bias: CoordinateBias | null,
    signal: AbortSignal,
): Promise<LocationResult[]> {
    const params = new URLSearchParams({ q: query });

    if (bias !== null) {
        params.set('lat', String(bias.latitude));
        params.set('lon', String(bias.longitude));
    }

    const response = await fetch(`/locations/search?${params.toString()}`, {
        signal,
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        throw new Error(
            `Location search failed with status ${String(response.status)}.`,
        );
    }

    const payload: unknown = await response.json();

    if (!isRecord(payload) || !Array.isArray(payload['results'])) {
        throw new Error('Invalid location search response.');
    }

    const results: LocationResult[] = [];

    for (const item of payload['results']) {
        const parsed = parseLocationResult(item);

        if (parsed !== null) {
            results.push(parsed);
        }
    }

    return results;
}

export async function reverseGeocode(
    latitude: number,
    longitude: number,
    signal: AbortSignal,
): Promise<LocationResult | null> {
    const params = new URLSearchParams({
        lat: String(latitude),
        lon: String(longitude),
    });

    const response = await fetch(`/locations/reverse?${params.toString()}`, {
        signal,
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        throw new Error(
            `Reverse geocoding failed with status ${String(response.status)}.`,
        );
    }

    const payload: unknown = await response.json();

    if (!isRecord(payload) || !('result' in payload)) {
        throw new Error('Invalid reverse geocoding response.');
    }

    if (payload['result'] === null) {
        return null;
    }

    const result = parseLocationResult(payload['result']);

    if (result === null) {
        throw new Error('Invalid reverse geocoding result.');
    }

    return result;
}
