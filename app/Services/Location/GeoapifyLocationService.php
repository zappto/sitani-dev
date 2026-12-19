<?php

declare(strict_types=1);

namespace App\Services\Location;

use App\Data\LocationPlaceData;
use App\Exceptions\LocationLookupException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class GeoapifyLocationService
{
    private const string BASE_URL = 'https://api.geoapify.com';

    /**
     * @return list<LocationPlaceData>
     */
    public function search(string $query, ?float $latitude, ?float $longitude): array
    {
        $query = trim($query);
        $apiKey = $this->apiKey();
        $cacheKey = 'geoapify:search:v2:'.hash('sha256', implode('|', [
            $query,
            $latitude === null ? '' : $this->formatNumber($latitude),
            $longitude === null ? '' : $this->formatNumber($longitude),
        ]));

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return LocationPlaceData::listFromGeoapifyFeatures($cached, 5);
        }

        $params = [
            'text' => $query,
            'format' => 'geojson',
            'limit' => 5,
            'lang' => 'id',
            'filter' => 'countrycode:id',
            'apiKey' => $apiKey,
        ];

        if ($latitude !== null && $longitude !== null) {
            $params['bias'] = 'proximity:'.$this->formatNumber($longitude).','.$this->formatNumber($latitude);
        }

        $payload = $this->request('/v1/geocode/autocomplete', $params);
        $rawFeatures = $payload['features'] ?? [];
        $features = is_array($rawFeatures) ? array_values($rawFeatures) : [];

        Cache::put($cacheKey, $features, now()->addDay());

        return LocationPlaceData::listFromGeoapifyFeatures($features, 5);
    }

    public function reverse(float $latitude, float $longitude): ?LocationPlaceData
    {
        $apiKey = $this->apiKey();
        $cacheKey = 'geoapify:reverse:v2:'.hash('sha256', implode('|', [
            $this->formatNumber($latitude),
            $this->formatNumber($longitude),
        ]));

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            $places = LocationPlaceData::listFromGeoapifyFeatures($cached, 1);

            return $places[0] ?? null;
        }

        $payload = $this->request('/v1/geocode/reverse', [
            'lat' => $this->formatNumber($latitude),
            'lon' => $this->formatNumber($longitude),
            'format' => 'geojson',
            'limit' => 1,
            'lang' => 'id',
            'apiKey' => $apiKey,
        ]);

        $rawFeatures = $payload['features'] ?? [];
        $features = is_array($rawFeatures) ? array_values($rawFeatures) : [];

        Cache::put($cacheKey, $features, now()->addDay());

        $places = LocationPlaceData::listFromGeoapifyFeatures($features, 1);

        return $places[0] ?? null;
    }

    private function apiKey(): string
    {
        $key = config('services.geoapify.key');

        if (! is_string($key) || trim($key) === '') {
            throw new LocationLookupException('Geoapify API key is not configured.');
        }

        return trim($key);
    }

    /**
     * @param  array<string, string|int>  $params
     * @return array<array-key, mixed>
     */
    private function request(string $path, array $params): array
    {
        try {
            $response = Http::connectTimeout(3)
                ->timeout(5)
                ->withoutRedirecting()
                ->acceptJson()
                ->get(self::BASE_URL.$path, $params);
        } catch (ConnectionException) {
            throw new LocationLookupException('Geoapify request failed.');
        }

        if (! $response->successful()) {
            throw new LocationLookupException('Geoapify returned an error response.');
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new LocationLookupException('Geoapify returned an invalid response.');
        }

        return $payload;
    }

    private function formatNumber(float $value): string
    {
        $formatted = number_format($value, 7, '.', '');
        $trimmed = rtrim(rtrim($formatted, '0'), '.');

        return $trimmed === '-0' ? '0' : $trimmed;
    }
}
