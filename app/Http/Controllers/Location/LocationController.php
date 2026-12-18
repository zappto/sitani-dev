<?php

declare(strict_types=1);

namespace App\Http\Controllers\Location;

use App\Data\LocationPlaceData;
use App\Exceptions\LocationLookupException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Location\ReverseLocationRequest;
use App\Http\Requests\Location\SearchLocationRequest;
use App\Services\Location\GeoapifyLocationService;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    public function search(SearchLocationRequest $request, GeoapifyLocationService $service): JsonResponse
    {
        $validated = $request->validated();

        try {
            $places = $service->search(
                (string) $validated['q'],
                $this->optionalFloat($validated['lat'] ?? null),
                $this->optionalFloat($validated['lon'] ?? null),
            );
        } catch (LocationLookupException) {
            return $this->unavailable();
        }

        return response()->json([
            'results' => array_map(
                static fn (LocationPlaceData $place): array => $place->toArray(),
                $places,
            ),
        ]);
    }

    public function reverse(ReverseLocationRequest $request, GeoapifyLocationService $service): JsonResponse
    {
        $validated = $request->validated();

        try {
            $place = $service->reverse(
                (float) $validated['lat'],
                (float) $validated['lon'],
            );
        } catch (LocationLookupException) {
            return $this->unavailable();
        }

        return response()->json([
            'result' => $place?->toArray(),
        ]);
    }

    private function optionalFloat(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    private function unavailable(): JsonResponse
    {
        return response()->json([
            'message' => __('Layanan pencarian lokasi sedang tidak tersedia.'),
        ], 503);
    }
}
