import type { ReactElement } from 'react';
import { LocationMap } from '@/components/location/location-map';
import type { MapViewport } from '@/components/ui/map';
import type { AddressLookupState } from '@/hooks/use-reverse-geocoding';

type LocationMapSectionProps = {
    latitude: number | null;
    longitude: number | null;
    viewport: MapViewport;
    addressLookup: AddressLookupState;
    onViewportChange: (viewport: MapViewport) => void;
    onSelect: (latitude: number, longitude: number) => void;
};

export function LocationMapSection({
    latitude,
    longitude,
    viewport,
    addressLookup,
    onViewportChange,
    onSelect,
}: LocationMapSectionProps): ReactElement {
    return (
        <div className="space-y-2">
            <p className="text-sm text-muted-foreground">
                Klik peta atau geser penanda untuk menetapkan titik. Tombol
                target memakai lokasi GPS perangkat.
            </p>
            <LocationMap
                latitude={latitude}
                longitude={longitude}
                viewport={viewport}
                onViewportChange={onViewportChange}
                onSelect={onSelect}
            />
            {addressLookup.status === 'loading' && (
                <p role="status" className="text-sm text-muted-foreground">
                    Mengambil alamat dari titik lokasi...
                </p>
            )}
            {addressLookup.status === 'error' && (
                <p role="status" className="text-sm text-muted-foreground">
                    {addressLookup.message}
                </p>
            )}
        </div>
    );
}
