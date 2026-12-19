import type { ReactElement } from 'react';
import { useCallback, useEffect, useEffectEvent, useState } from 'react';
import {
    Map,
    MapControls,
    MapMarker,
    MarkerContent,
} from '@/components/ui/map';
import type { MapViewport } from '@/components/ui/map';
import type { Map as MapLibreMap, MapMouseEvent } from 'maplibre-gl';

type LocationMapProps = {
    latitude: number | null;
    longitude: number | null;
    viewport: MapViewport;
    onViewportChange: (viewport: MapViewport) => void;
    onSelect: (latitude: number, longitude: number) => void;
};

export function LocationMap({
    latitude,
    longitude,
    viewport,
    onViewportChange,
    onSelect,
}: LocationMapProps): ReactElement {
    const [map, setMap] = useState<MapLibreMap | null>(null);
    const mapRef = useCallback((instance: MapLibreMap | null) => {
        setMap(instance);
    }, []);
    const handleMapClick = useEffectEvent((event: MapMouseEvent) => {
        onSelect(event.lngLat.lat, event.lngLat.lng);
    });

    useEffect(() => {
        if (!map) {
            return;
        }

        const listener = (event: MapMouseEvent) => {
            handleMapClick(event);
        };

        map.on('click', listener);

        return () => {
            map.off('click', listener);
        };
    }, [map]);

    const hasPoint = latitude !== null && longitude !== null;

    return (
        <div
            data-test="location-map"
            className="h-[220px] w-full overflow-hidden rounded-xl border border-border sm:h-64"
        >
            <Map
                ref={mapRef}
                theme="light"
                viewport={viewport}
                onViewportChange={onViewportChange}
                className="h-full w-full"
            >
                {hasPoint && latitude !== null && longitude !== null && (
                    <MapMarker
                        longitude={longitude}
                        latitude={latitude}
                        draggable
                        onDragEnd={({ lng, lat }) => {
                            onSelect(lat, lng);
                        }}
                    >
                        <MarkerContent>
                            <span
                                aria-hidden="true"
                                data-test="location-marker"
                                className="block size-4 rounded-full border-2 border-white bg-primary shadow"
                            />
                        </MarkerContent>
                    </MapMarker>
                )}
                <MapControls
                    showLocate
                    onLocate={({ latitude: lat, longitude: lon }) => {
                        onSelect(lat, lon);
                    }}
                />
            </Map>
        </div>
    );
}
