<?php

declare(strict_types=1);

use App\Enums\CategoryStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function ms05CatalogSeller(): SellerProfile
{
    $seller = User::factory()->create();

    return SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Kelompok Tani MS05',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'status' => SellerStatus::Active,
    ]);
}

function ms05CatalogCategory(string $name, CategoryStatus $status = CategoryStatus::Active): Category
{
    return Category::factory()->create([
        'name' => $name,
        'status' => $status,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms05CatalogProduct(SellerProfile $profile, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $profile->user_id,
        'category_id' => null,
        'name' => 'Produk MS05',
        'description' => 'Deskripsi produk MS05',
        'price' => 5000,
        'unit' => 'kg',
        'stock' => 10,
        'location' => 'Semarang',
        'latitude' => null,
        'longitude' => null,
        'status' => ProductStatus::Active,
    ], $overrides));
}

test('catalog filters by active category, price range, and keyword together', function () {
    $profile = ms05CatalogSeller();
    $sayuran = ms05CatalogCategory('Sayuran MS05');
    $buah = ms05CatalogCategory('Buah MS05');
    $inactive = ms05CatalogCategory('Sayuran Nonaktif MS05', CategoryStatus::Inactive);

    $murah = ms05CatalogProduct($profile, [
        'category_id' => $sayuran->id,
        'name' => 'Bayam Filter Murah',
        'price' => 5000,
        'created_at' => now()->subMinutes(4),
    ]);
    $sedang = ms05CatalogProduct($profile, [
        'category_id' => $sayuran->id,
        'name' => 'Bayam Filter Sedang',
        'price' => 20000,
        'created_at' => now()->subMinutes(3),
    ]);
    ms05CatalogProduct($profile, [
        'category_id' => $sayuran->id,
        'name' => 'Bayam Filter Mahal',
        'price' => 25000,
        'created_at' => now()->subMinutes(2),
    ]);
    ms05CatalogProduct($profile, [
        'category_id' => $buah->id,
        'name' => 'Bayam Filter Buah',
        'price' => 10000,
        'created_at' => now()->subMinute(),
    ]);
    ms05CatalogProduct($profile, [
        'category_id' => $sayuran->id,
        'name' => 'Bayam Filter Nonaktif',
        'price' => 7000,
        'status' => ProductStatus::Inactive,
    ]);

    $response = $this->get(route('products.index', [
        'q' => 'Bayam Filter',
        'category_id' => $sayuran->id,
        'min_price' => '5000',
        'max_price' => '20000',
    ]))->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('products/index')
        ->where('q', 'Bayam Filter')
        ->where('filters.category_id', $sayuran->id)
        ->where('filters.min_price', 5000)
        ->where('filters.max_price', 20000)
        ->where('filters.address', null)
        ->where('filters.latitude', null)
        ->where('filters.longitude', null)
        ->has('products.data', 2)
        ->where('products.meta.total', 2)
        ->where('categories', fn ($categories) => collect($categories)->pluck('id')->all() === [$buah->id, $sayuran->id])
        ->missing('products.data.0.user_id'),
    );

    $ids = array_column($response->inertiaProps('products.data'), 'id');

    expect($ids)->toEqualCanonicalizing([$murah->id, $sedang->id])
        ->and($response->inertiaProps('products.data.0.distance_km'))->toBeNull();

    $this->get(route('products.index', [
        'category_id' => $inactive->id,
    ]))->assertSessionHasErrors('category_id');

    $this->get(route('products.index', [
        'category_id' => '00000000-0000-7000-8000-000000000000',
    ]))->assertSessionHasErrors('category_id');

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 4)
            ->where('products.meta.total', 4),
        );
});

test('catalog filters price inclusively and supports open-ended ranges', function () {
    $profile = ms05CatalogSeller();
    $category = ms05CatalogCategory('Sayuran Harga MS05');

    $batasBawah = ms05CatalogProduct($profile, ['category_id' => $category->id, 'name' => 'Harga Batas Bawah', 'price' => 1000]);
    $tengah = ms05CatalogProduct($profile, ['category_id' => $category->id, 'name' => 'Harga Tengah', 'price' => 5000]);
    $batasAtas = ms05CatalogProduct($profile, ['category_id' => $category->id, 'name' => 'Harga Batas Atas', 'price' => 10000]);

    $this->get(route('products.index', ['min_price' => '1000', 'max_price' => '10000']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 3)
            ->where('filters.min_price', 1000)
            ->where('filters.max_price', 10000),
        );

    $this->get(route('products.index', ['min_price' => '5000']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 2)
            ->where('filters.min_price', 5000)
            ->where('filters.max_price', null),
        );

    $this->get(route('products.index', ['max_price' => '1000']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $batasBawah->id)
            ->where('filters.max_price', 1000),
        );

    $this->get(route('products.index', ['min_price' => '0', 'max_price' => '10000']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 3));

    expect([$batasBawah->id, $tengah->id, $batasAtas->id])->toHaveCount(3);
});

test('catalog rejects invalid filter and location query values', function (array $query, string $errorField) {
    $this->from(route('products.index'))
        ->get(route('products.index', $query))
        ->assertSessionHasErrors($errorField);
})->with([
    'min price negative' => [['min_price' => '-1'], 'min_price'],
    'min price non integer' => [['min_price' => '10.5'], 'min_price'],
    'max price over limit' => [['max_price' => '1000000000000'], 'max_price'],
    'max price below min price' => [['min_price' => '20000', 'max_price' => '10000'], 'max_price'],
    'latitude out of range' => [['latitude' => '90.1', 'longitude' => '110.4'], 'latitude'],
    'longitude out of range' => [['latitude' => '-6.9', 'longitude' => '-180.1'], 'longitude'],
    'latitude without longitude' => [['latitude' => '-6.9'], 'longitude'],
    'longitude without latitude' => [['longitude' => '110.4'], 'latitude'],
    'latitude non numeric' => [['latitude' => 'utara', 'longitude' => '110.4'], 'latitude'],
    'address too long' => [['address' => str_repeat('a', 256)], 'address'],
    'unknown filter' => [['sort' => 'price'], 'sort'],
]);

test('catalog without location keeps latest ordering and exposes null filters', function () {
    $profile = ms05CatalogSeller();
    $oldest = ms05CatalogProduct($profile, ['name' => 'Urutan Lama', 'created_at' => now()->subMinutes(3)]);
    $middle = ms05CatalogProduct($profile, ['name' => 'Urutan Tengah', 'created_at' => now()->subMinutes(2)]);
    $newest = ms05CatalogProduct($profile, ['name' => 'Urutan Baru', 'created_at' => now()->subMinute()]);

    $response = $this->get(route('products.index'))->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->where('filters.category_id', null)
        ->where('filters.min_price', null)
        ->where('filters.max_price', null)
        ->where('filters.address', null)
        ->where('filters.latitude', null)
        ->where('filters.longitude', null)
        ->has('products.data', 3)
        ->where('products.data.0.id', $newest->id)
        ->where('products.data.0.distance_km', null)
        ->where('products.data.1.id', $middle->id)
        ->where('products.data.1.distance_km', null)
        ->where('products.data.2.id', $oldest->id)
        ->where('products.data.2.distance_km', null),
    );
});

test('catalog orders products by haversine distance and puts products without coordinates last', function () {
    $profile = ms05CatalogSeller();
    $category = ms05CatalogCategory('Lokasi MS05');

    $far = ms05CatalogProduct($profile, [
        'category_id' => $category->id,
        'name' => 'Produk Jakarta',
        'location' => 'Jakarta',
        'latitude' => '-6.2088',
        'longitude' => '106.8456',
        'created_at' => now()->subMinute(),
    ]);
    $missing = ms05CatalogProduct($profile, [
        'category_id' => $category->id,
        'name' => 'Produk Tanpa Koordinat',
        'location' => 'Lokasi Teks Saja',
        'latitude' => null,
        'longitude' => null,
        'created_at' => now(),
    ]);
    $near = ms05CatalogProduct($profile, [
        'category_id' => $category->id,
        'name' => 'Produk Dekat',
        'location' => 'Semarang Selatan',
        'latitude' => '-7.0051',
        'longitude' => '110.4381',
        'created_at' => now()->subMinutes(4),
    ]);
    $mid = ms05CatalogProduct($profile, [
        'category_id' => $category->id,
        'name' => 'Produk Menengah',
        'location' => 'Ungaran',
        'latitude' => '-7.0513',
        'longitude' => '110.4100',
        'created_at' => now()->subMinutes(3),
    ]);
    $same = ms05CatalogProduct($profile, [
        'category_id' => $category->id,
        'name' => 'Produk Titik Sama',
        'location' => 'Simpang Lima',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
        'created_at' => now()->subMinutes(5),
    ]);
    ms05CatalogProduct($profile, [
        'category_id' => $category->id,
        'name' => 'Produk Nonaktif Dekat',
        'status' => ProductStatus::Inactive,
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ]);

    $response = $this->get(route('products.index', [
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
        'address' => 'Simpang Lima, Semarang',
    ]))->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->where('filters.address', 'Simpang Lima, Semarang')
        ->where('filters.latitude', -6.9903)
        ->where('filters.longitude', 110.4229)
        ->has('products.data', 5)
        ->where('products.meta.total', 5),
    );

    $products = $response->inertiaProps('products.data');
    $ids = array_column($products, 'id');
    $distances = array_column($products, 'distance_km');

    expect($ids)->toBe([$same->id, $near->id, $mid->id, $far->id, $missing->id])
        ->and((float) $distances[0])->toEqualWithDelta(0.0, 0.01)
        ->and((float) $distances[1])->toEqualWithDelta(2.35, 0.02)
        ->and((float) $distances[2])->toEqualWithDelta(6.93, 0.02)
        ->and((float) $distances[3])->toEqualWithDelta(404.58, 0.05)
        ->and($distances[4])->toBeNull()
        ->and($products[0]['location'])->toBe('Simpang Lima')
        ->and($products[0]['seller_name'])->toBe('Kelompok Tani MS05');
});

test('catalog location search keeps products from other regions when no local product matches', function () {
    $profile = ms05CatalogSeller();
    $category = ms05CatalogCategory('Fallback MS05');
    $semarang = ms05CatalogProduct($profile, [
        'category_id' => $category->id,
        'name' => 'Produk Semarang Fallback',
        'location' => 'Semarang',
        'latitude' => '-6.9932',
        'longitude' => '110.4203',
        'created_at' => now()->subMinute(),
    ]);
    $solo = ms05CatalogProduct($profile, [
        'category_id' => $category->id,
        'name' => 'Produk Solo Fallback',
        'location' => 'Surakarta',
        'latitude' => '-7.5755',
        'longitude' => '110.8243',
        'created_at' => now()->subMinutes(2),
    ]);
    $withoutCoords = ms05CatalogProduct($profile, [
        'category_id' => $category->id,
        'name' => 'Produk Tanpa Titik Fallback',
        'location' => 'Lainnya',
        'latitude' => null,
        'longitude' => null,
        'created_at' => now(),
    ]);

    $response = $this->get(route('products.index', [
        'latitude' => '-6.2088',
        'longitude' => '106.8456',
        'category_id' => $category->id,
    ]))->assertOk();

    $products = $response->inertiaProps('products.data');

    expect(array_column($products, 'id'))->toBe([$semarang->id, $solo->id, $withoutCoords->id])
        ->and((float) $products[0]['distance_km'])->toEqualWithDelta(404.37, 0.1)
        ->and((float) $products[1]['distance_km'])->toEqualWithDelta(464.75, 0.1)
        ->and($products[2]['distance_km'])->toBeNull();
});

test('catalog pagination preserves keyword, filters, and location query state', function () {
    $profile = ms05CatalogSeller();
    $category = ms05CatalogCategory('Pagination MS05');

    Product::factory()->count(13)->sequence(
        fn ($sequence) => [
            'name' => 'MS05Pagination '.$sequence->index,
            'category_id' => $category->id,
            'price' => 5000,
            'latitude' => '-6.9903',
            'longitude' => '110.4229',
            'created_at' => now()->subMinutes($sequence->index),
        ],
    )->create([
        'seller_id' => $profile->user_id,
        'status' => ProductStatus::Active,
    ]);

    $query = [
        'q' => 'MS05Pagination',
        'category_id' => $category->id,
        'min_price' => '1000',
        'max_price' => '10000',
        'address' => 'Simpang Lima',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ];

    $response = $this->get(route('products.index', $query))->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 12)
        ->where('products.meta.current_page', 1)
        ->where('products.meta.last_page', 2)
        ->where('products.meta.total', 13),
    );

    $next = (string) $response->inertiaProps('products.links.next');

    expect($next)->toContain('page=2')
        ->toContain('q=MS05Pagination')
        ->toContain('category_id='.$category->id)
        ->toContain('min_price=1000')
        ->toContain('max_price=10000')
        ->toContain('address=Simpang')
        ->toContain('latitude=-6.9903')
        ->toContain('longitude=110.4229');

    $this->get(route('products.index', [...$query, 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.meta.current_page', 2)
            ->where('products.meta.total', 13),
        );
});

test('catalog with filters and location stays within bounded query count', function () {
    $profile = ms05CatalogSeller();
    $category = ms05CatalogCategory('Query MS05');

    Product::factory()->count(6)->create([
        'seller_id' => $profile->user_id,
        'category_id' => $category->id,
        'name' => 'Query MS05 Produk',
        'price' => 5000,
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
        'status' => ProductStatus::Active,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $this->get(route('products.index', [
            'q' => 'Query MS05',
            'category_id' => $category->id,
            'min_price' => '1000',
            'max_price' => '10000',
            'latitude' => '-6.9903',
            'longitude' => '110.4229',
        ]))->assertOk();
        $queryCount = count(DB::getQueryLog());
    } finally {
        DB::disableQueryLog();
    }

    expect($queryCount)->toBeLessThanOrEqual(8);
});
