<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();
    config()->set('services.geoapify.key', 'test-geoapify-key');
});

function geoapifyFeature(string $label, float $latitude, float $longitude): array
{
    return [
        'properties' => [
            'formatted' => $label,
            'lat' => $latitude,
            'lon' => $longitude,
        ],
    ];
}

test('guests cannot use location proxies', function () {
    $this->getJson(route('locations.search', ['q' => 'Semarang']))->assertUnauthorized();
    $this->getJson(route('locations.reverse', ['lat' => '-6.9932', 'lon' => '110.4203']))->assertUnauthorized();
});

test('search proxies geoapify autocomplete and returns only parsed results', function () {
    Http::fake([
        'https://api.geoapify.com/v1/geocode/autocomplete*' => Http::response([
            'features' => [
                geoapifyFeature('Semarang, Jawa Tengah, Indonesia', -6.9932, 110.4203),
                ['properties' => ['formatted' => '', 'lat' => 0, 'lon' => 0]],
            ],
        ]),
    ]);

    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->getJson(route('locations.search', [
            'q' => '  Semarang  ',
            'lat' => '-6.9932',
            'lon' => '110.425',
        ]));

    $response
        ->assertOk()
        ->assertExactJson([
            'results' => [
                [
                    'label' => 'Semarang, Jawa Tengah, Indonesia',
                    'latitude' => -6.9932,
                    'longitude' => 110.4203,
                ],
            ],
        ]);

    expect($response->getContent())->not->toContain('test-geoapify-key');

    Http::assertSent(function (ClientRequest $request): bool {
        $query = [];
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return str_starts_with($request->url(), 'https://api.geoapify.com/v1/geocode/autocomplete?')
            && ($query['text'] ?? null) === 'Semarang'
            && ($query['format'] ?? null) === 'geojson'
            && ($query['lang'] ?? null) === 'id'
            && ($query['limit'] ?? null) === '5'
            && ($query['filter'] ?? null) === 'countrycode:id'
            && ($query['bias'] ?? null) === 'proximity:110.425,-6.9932'
            && ($query['apiKey'] ?? null) === 'test-geoapify-key';
    });
});

test('search without coordinates does not send a proximity bias', function () {
    Http::fake([
        'https://api.geoapify.com/v1/geocode/autocomplete*' => Http::response(['features' => []]),
    ]);

    $this->actingAs(User::factory()->create())
        ->getJson(route('locations.search', ['q' => 'Kudus']))
        ->assertOk()
        ->assertExactJson(['results' => []]);

    Http::assertSent(function (ClientRequest $request): bool {
        $query = [];
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return ($query['text'] ?? null) === 'Kudus'
            && ! array_key_exists('bias', $query);
    });
});

test('search validates query and rejects unknown fields without calling geoapify', function (array $query, string $field) {
    Http::fake();

    $this->actingAs(User::factory()->create())
        ->getJson(route('locations.search', $query))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    Http::assertNothingSent();
})->with([
    'missing query' => [[], 'q'],
    'short query' => [['q' => 'Se'], 'q'],
    'long query' => [['q' => str_repeat('a', 121)], 'q'],
    'partial latitude' => [['q' => 'Semarang', 'lat' => '-6.9932'], 'lon'],
    'partial longitude' => [['q' => 'Semarang', 'lon' => '110.4203'], 'lat'],
    'latitude out of range' => [['q' => 'Semarang', 'lat' => '91', 'lon' => '110.4203'], 'lat'],
    'longitude out of range' => [['q' => 'Semarang', 'lat' => '-6.9932', 'lon' => '181'], 'lon'],
    'unknown field' => [['q' => 'Semarang', 'apiKey' => 'leak'], 'apiKey'],
]);

test('search caches identical queries', function () {
    Http::fake([
        'https://api.geoapify.com/v1/geocode/autocomplete*' => Http::response([
            'features' => [geoapifyFeature('Semarang, Indonesia', -6.9932, 110.4203)],
        ]),
    ]);

    $user = User::factory()->create();

    foreach ([1, 2] as $attempt) {
        $this->actingAs($user)
            ->getJson(route('locations.search', ['q' => 'Semarang']))
            ->assertOk()
            ->assertJsonPath('results.0.label', 'Semarang, Indonesia');
    }

    Http::assertSentCount(1);
});

test('reverse proxy returns an address or null', function () {
    Http::fake([
        'https://api.geoapify.com/v1/geocode/reverse*' => Http::sequence()
            ->push(['features' => [geoapifyFeature('Jl. Contoh No. 1, Semarang', -6.9932, 110.4203)]])
            ->push(['features' => []]),
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('locations.reverse', ['lat' => '-6.9932', 'lon' => '110.4203']))
        ->assertOk()
        ->assertExactJson([
            'result' => [
                'label' => 'Jl. Contoh No. 1, Semarang',
                'latitude' => -6.9932,
                'longitude' => 110.4203,
            ],
        ]);

    Cache::flush();

    $this->actingAs($user)
        ->getJson(route('locations.reverse', ['lat' => '-6.9932', 'lon' => '110.4203']))
        ->assertOk()
        ->assertExactJson(['result' => null]);

    Http::assertSent(function (ClientRequest $request): bool {
        $query = [];
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return str_starts_with($request->url(), 'https://api.geoapify.com/v1/geocode/reverse?')
            && ($query['lat'] ?? null) === '-6.9932'
            && ($query['lon'] ?? null) === '110.4203'
            && ($query['format'] ?? null) === 'geojson'
            && ($query['limit'] ?? null) === '1'
            && ($query['lang'] ?? null) === 'id'
            && ($query['apiKey'] ?? null) === 'test-geoapify-key';
    });
});

test('reverse validates coordinates and rejects unknown fields', function (array $query, string $field) {
    Http::fake();

    $this->actingAs(User::factory()->create())
        ->getJson(route('locations.reverse', $query))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    Http::assertNothingSent();
})->with([
    'missing latitude' => [['lon' => '110.4203'], 'lat'],
    'missing longitude' => [['lat' => '-6.9932'], 'lon'],
    'latitude out of range' => [['lat' => '-91', 'lon' => '110.4203'], 'lat'],
    'longitude out of range' => [['lat' => '-6.9932', 'lon' => '181'], 'lon'],
    'unknown field' => [['lat' => '-6.9932', 'lon' => '110.4203', 'extra' => 'x'], 'extra'],
]);

test('missing geoapify key returns generic service unavailable without an outbound request', function () {
    config()->set('services.geoapify.key', null);
    Http::fake();

    $response = $this->actingAs(User::factory()->create())
        ->getJson(route('locations.search', ['q' => 'Semarang']));

    $response
        ->assertStatus(503)
        ->assertExactJson(['message' => 'Layanan pencarian lokasi sedang tidak tersedia.']);

    Http::assertNothingSent();
});

test('upstream failures return generic service unavailable without leaking the api key', function (string $failure) {
    if ($failure === 'connection') {
        Http::fake(function (): never {
            throw new ConnectionException('Connection failed https://api.geoapify.com?apiKey=test-geoapify-key');
        });
    } elseif ($failure === 'invalid json') {
        Http::fake([
            'https://api.geoapify.com/v1/geocode/autocomplete*' => Http::response('not-json', 200),
        ]);
    } else {
        Http::fake([
            'https://api.geoapify.com/v1/geocode/autocomplete*' => Http::response(['error' => 'upstream'], 500),
        ]);
    }

    $response = $this->actingAs(User::factory()->create())
        ->getJson(route('locations.search', ['q' => 'Semarang']));

    $response
        ->assertStatus(503)
        ->assertExactJson(['message' => 'Layanan pencarian lokasi sedang tidak tersedia.']);

    expect($response->getContent())->not->toContain('test-geoapify-key')
        ->and($response->getContent())->not->toContain('api.geoapify.com');
})->with(['connection', 'invalid json', 'http 500']);

test('upstream redirects are not followed', function () {
    Http::fake([
        'https://api.geoapify.com/v1/geocode/autocomplete*' => Http::response('', 302, [
            'Location' => 'https://redirected.example/location',
        ]),
        'https://redirected.example/*' => Http::response([
            'features' => [geoapifyFeature('Redirected', -6.9932, 110.4203)],
        ]),
    ]);

    $response = $this->actingAs(User::factory()->create())
        ->getJson(route('locations.search', ['q' => 'Semarang']));

    $response
        ->assertStatus(503)
        ->assertExactJson(['message' => 'Layanan pencarian lokasi sedang tidak tersedia.']);

    Http::assertSentCount(1);
    Http::assertNotSent(fn (ClientRequest $request): bool => str_contains($request->url(), 'redirected.example'));
});

test('location endpoints are throttled', function () {
    Http::fake([
        'https://api.geoapify.com/v1/geocode/reverse*' => Http::response(['features' => []]),
    ]);

    $user = User::factory()->create();
    $query = ['lat' => '-6.9932', 'lon' => '110.4203'];

    for ($attempt = 0; $attempt < 60; $attempt++) {
        $this->actingAs($user)
            ->getJson(route('locations.reverse', $query))
            ->assertOk();
    }

    $this->actingAs($user)
        ->getJson(route('locations.reverse', $query))
        ->assertTooManyRequests();
});
