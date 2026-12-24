<?php

declare(strict_types=1);

use App\Enums\CategoryStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(CarbonImmutable::create(2026, 12, 23, 12, 0, 0, 'UTC'));
});

function ms13RadSeller(): User
{
    $seller = User::factory()->create();
    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Radius MS13',
        'status' => SellerStatus::Active,
        'location' => 'Semarang',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ]);

    return $seller;
}

function ms13RadCategory(string $name = 'Sayuran Radius', CategoryStatus $status = CategoryStatus::Active): Category
{
    return Category::factory()->create(['name' => $name, 'status' => $status]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms13RadProduct(User $seller, ?Category $category, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $seller->id,
        'category_id' => $category?->id,
        'name' => 'Produk Radius',
        'price' => 5000,
        'stock' => 10,
        'status' => ProductStatus::Active,
        'location' => 'Semarang',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ], $overrides));
}

test('radius filters nearby products and orders them by distance', function () {
    $seller = ms13RadSeller();
    $category = ms13RadCategory();

    $zero = ms13RadProduct($seller, $category, ['name' => 'Radius Nol', 'latitude' => '-6.9903', 'longitude' => '110.4229', 'created_at' => now()->subMinutes(4)]);
    $near = ms13RadProduct($seller, $category, ['name' => 'Radius Dekat', 'latitude' => '-7.0051', 'longitude' => '110.4381', 'created_at' => now()->subMinutes(2)]);
    $far = ms13RadProduct($seller, $category, ['name' => 'Radius Jauh', 'location' => 'Jakarta', 'latitude' => '-6.2088', 'longitude' => '106.8456']);
    $noCoordinates = ms13RadProduct($seller, $category, ['name' => 'Radius Tanpa Koordinat', 'latitude' => null, 'longitude' => null]);
    $inactiveNear = ms13RadProduct($seller, $category, ['name' => 'Radius Nonaktif', 'status' => ProductStatus::Inactive]);
    $emptyNear = ms13RadProduct($seller, $category, ['name' => 'Radius Stok Habis', 'stock' => 0, 'latitude' => '-7.0051', 'longitude' => '110.4381', 'created_at' => now()->subMinutes(3)]);

    $local = $this->get(route('products.index', [
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
        'radius_km' => '5',
    ]))->assertOk();

    $local->assertInertia(fn (Assert $page) => $page
        ->component('products/index')
        ->where('filters.radius_km', 5)
        ->where('location_fallback', false)
        ->has('products.data', 3)
        ->where('products.meta.total', 3),
    );

    $products = $local->inertiaProps('products.data');
    $ids = array_column($products, 'id');

    expect($ids)->toBe([$zero->id, $near->id, $emptyNear->id])
        ->and((float) $products[0]['distance_km'])->toEqualWithDelta(0.0, 0.01)
        ->and((float) $products[1]['distance_km'])->toEqualWithDelta(2.35, 0.02)
        ->and((float) $products[2]['distance_km'])->toEqualWithDelta(2.35, 0.02)
        ->and($ids)->not->toContain($far->id)
        ->and($ids)->not->toContain($noCoordinates->id)
        ->and($ids)->not->toContain($inactiveNear->id);

    $wide = $this->get(route('products.index', [
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
        'radius_km' => '500',
    ]))->assertOk();
    $wideIds = array_column($wide->inertiaProps('products.data'), 'id');

    expect($wideIds)->toBe([$zero->id, $near->id, $emptyNear->id, $far->id])
        ->and($wide->inertiaProps('location_fallback'))->toBeFalse();
});

test('radius search falls back to global distance results when local results are empty', function () {
    $seller = ms13RadSeller();
    $category = ms13RadCategory('Fallback Radius');

    $far = ms13RadProduct($seller, $category, [
        'name' => 'Global Jauh',
        'location' => 'Jakarta',
        'latitude' => '-6.2088',
        'longitude' => '106.8456',
    ]);
    $noCoordinates = ms13RadProduct($seller, $category, [
        'name' => 'Global Tanpa Koordinat',
        'latitude' => null,
        'longitude' => null,
    ]);

    $response = $this->get(route('products.index', [
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
        'radius_km' => '5',
        'category_id' => $category->id,
    ]))->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->where('filters.radius_km', 5)
        ->where('location_fallback', true)
        ->has('products.data', 2)
        ->where('products.meta.total', 2),
    );

    $products = $response->inertiaProps('products.data');

    expect(array_column($products, 'id'))->toBe([$far->id, $noCoordinates->id])
        ->and((float) $products[0]['distance_km'])->toEqualWithDelta(404.58, 0.1)
        ->and($products[1]['distance_km'])->toBeNull();
});

test('radius query combines with keyword category and price filters', function () {
    $seller = ms13RadSeller();
    $sayuran = ms13RadCategory('Sayuran Kombinasi');
    $buah = ms13RadCategory('Buah Kombinasi');

    $match = ms13RadProduct($seller, $sayuran, ['name' => 'Bayam Radius Murah', 'price' => 5000]);
    $expensive = ms13RadProduct($seller, $sayuran, ['name' => 'Bayam Radius Mahal', 'price' => 50000]);
    $otherCategory = ms13RadProduct($seller, $buah, ['name' => 'Bayam Radius Buah', 'price' => 5000]);
    $far = ms13RadProduct($seller, $sayuran, [
        'name' => 'Bayam Radius Jakarta',
        'price' => 5000,
        'location' => 'Jakarta',
        'latitude' => '-6.2088',
        'longitude' => '106.8456',
    ]);
    $noCoordinates = ms13RadProduct($seller, $sayuran, [
        'name' => 'Bayam Radius Tanpa Titik',
        'price' => 5000,
        'latitude' => null,
        'longitude' => null,
    ]);

    $response = $this->get(route('products.index', [
        'q' => 'Bayam Radius',
        'category_id' => $sayuran->id,
        'min_price' => '1000',
        'max_price' => '10000',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
        'radius_km' => '10',
    ]))->assertOk();

    $ids = array_column($response->inertiaProps('products.data'), 'id');

    expect($ids)->toBe([$match->id])
        ->and($response->inertiaProps('location_fallback'))->toBeFalse()
        ->and($ids)->not->toContain($expensive->id)
        ->and($ids)->not->toContain($otherCategory->id)
        ->and($ids)->not->toContain($far->id)
        ->and($ids)->not->toContain($noCoordinates->id);
});

test('catalog rejects invalid radius input', function (array $query, string $field) {
    $this->from(route('products.index'))
        ->get(route('products.index', $query))
        ->assertSessionHasErrors($field);
})->with([
    'radius zero' => [['latitude' => '-6.9903', 'longitude' => '110.4229', 'radius_km' => '0'], 'radius_km'],
    'radius negative' => [['latitude' => '-6.9903', 'longitude' => '110.4229', 'radius_km' => '-1'], 'radius_km'],
    'radius over upper bound' => [['latitude' => '-6.9903', 'longitude' => '110.4229', 'radius_km' => '501'], 'radius_km'],
    'radius decimal' => [['latitude' => '-6.9903', 'longitude' => '110.4229', 'radius_km' => '2.5'], 'radius_km'],
    'radius not numeric' => [['latitude' => '-6.9903', 'longitude' => '110.4229', 'radius_km' => 'dekat'], 'radius_km'],
    'radius without coordinates' => [['radius_km' => '10'], 'radius_km'],
    'radius with latitude only' => [['latitude' => '-6.9903', 'radius_km' => '10'], 'radius_km'],
    'unknown radius related query' => [['latitude' => '-6.9903', 'longitude' => '110.4229', 'distance' => '10'], 'distance'],
]);

test('radius search handles empty catalog without errors', function () {
    $this->get(route('products.index', [
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
        'radius_km' => '10',
    ]))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('location_fallback', true)
            ->has('products.data', 0)
            ->where('products.meta.total', 0),
        );
});

test('radius search stays correct and bounded on a denser map', function () {
    $seller = ms13RadSeller();
    $category = ms13RadCategory('Peta Padat');

    $rows = [];
    for ($index = 0; $index < 30; $index++) {
        $offset = (($index % 10) - 5) * 0.004;
        $rows[] = [
            'id' => (string) Str::uuid7(),
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => "Radar Dekat {$index}",
            'description' => 'Produk peta padat',
            'price' => 5000,
            'unit' => 'kg',
            'stock' => 10,
            'image' => null,
            'location' => 'Semarang',
            'latitude' => -6.9903 + $offset,
            'longitude' => 110.4229 + $offset,
            'status' => ProductStatus::Active->value,
            'created_at' => CarbonImmutable::create(2026, 12, 22, 8, 0, 0, 'UTC'),
            'updated_at' => CarbonImmutable::create(2026, 12, 22, 8, 0, 0, 'UTC'),
        ];
    }
    for ($index = 0; $index < 40; $index++) {
        $rows[] = [
            'id' => (string) Str::uuid7(),
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => "Radar Jauh {$index}",
            'description' => 'Produk jauh',
            'price' => 5000,
            'unit' => 'kg',
            'stock' => 10,
            'image' => null,
            'location' => 'Jakarta',
            'latitude' => -6.2088 + ($index * 0.0001),
            'longitude' => 106.8456,
            'status' => ProductStatus::Active->value,
            'created_at' => CarbonImmutable::create(2026, 12, 22, 8, 0, 0, 'UTC'),
            'updated_at' => CarbonImmutable::create(2026, 12, 22, 8, 0, 0, 'UTC'),
        ];
    }
    foreach (array_chunk($rows, 50) as $chunk) {
        DB::table('products')->insert($chunk);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $response = $this->get(route('products.index', [
            'latitude' => '-6.9903',
            'longitude' => '110.4229',
            'radius_km' => '10',
        ]))->assertOk();
        $queryCount = count(DB::getQueryLog());
    } finally {
        DB::disableQueryLog();
    }

    $response->assertInertia(fn (Assert $page) => $page
        ->where('location_fallback', false)
        ->has('products.data', 12)
        ->where('products.meta.total', 30),
    );

    $distances = array_column($response->inertiaProps('products.data'), 'distance_km');

    expect($queryCount)->toBeLessThanOrEqual(10)
        ->and($distances)->not->toContain(null)
        ->and(max($distances))->toBeLessThan(10.0);
});
