<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function ms04Seller(array $profileOverrides = []): SellerProfile
{
    $seller = User::factory()->create([
        'name' => 'Nama Akun Privat',
        'email' => 'privat-ms04@example.com',
        'phone' => '081111111111',
    ]);

    return SellerProfile::factory()->create(array_merge([
        'user_id' => $seller->id,
        'seller_name' => 'Kelompok Tani Makmur',
        'description' => 'Sayuran segar harian',
        'contact' => '081234567890',
        'location' => 'Semarang',
    ], $profileOverrides));
}

function ms04Category(): Category
{
    $category = Category::query()->where('name', 'Sayuran')->first();

    return $category instanceof Category
        ? $category
        : Category::factory()->create(['name' => 'Sayuran']);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms04Product(SellerProfile $profile, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $profile->user_id,
        'category_id' => ms04Category()->id,
        'name' => 'Bayam Segar',
        'description' => 'Sayuran hijau segar',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 12,
        'image' => 'products/bayam.png',
        'location' => 'Semarang',
        'status' => ProductStatus::Active,
    ], $overrides));
}

test('guests can browse catalog with only active products and card fields', function () {
    Storage::fake('public');
    Storage::disk('public')->put('products/bayam.png', 'image');
    $profile = ms04Seller();
    $active = ms04Product($profile);
    $inactive = ms04Product($profile, [
        'name' => 'Produk Nonaktif',
        'status' => ProductStatus::Inactive,
    ]);
    $zeroStock = ms04Product($profile, [
        'name' => 'Produk Stok Habis',
        'stock' => 0,
        'category_id' => null,
    ]);

    $response = $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/index')
            ->where('q', null)
            ->has('products.data', 2)
            ->where('products.meta.total', 2)
            ->where('products.data.0.id', $zeroStock->id)
            ->where('products.data.0.name', 'Produk Stok Habis')
            ->where('products.data.0.is_orderable', false)
            ->where('products.data.0.category', null)
            ->missing('products.data.0.email')
            ->missing('products.data.0.seller_id')
            ->missing('products.data.0.description'),
        );

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.data.1.id', $active->id)
            ->where('products.data.1.name', 'Bayam Segar')
            ->where('products.data.1.price', 5000)
            ->where('products.data.1.unit', 'ikat')
            ->where('products.data.1.stock', 12)
            ->where('products.data.1.is_orderable', true)
            ->where('products.data.1.image_url', Storage::disk('public')->url('products/bayam.png'))
            ->where('products.data.1.location', 'Semarang')
            ->where('products.data.1.category.id', $active->category_id)
            ->where('products.data.1.category.name', 'Sayuran')
            ->where('products.data.1.seller_name', 'Kelompok Tani Makmur'),
        );

    $html = $this->get(route('products.index'))->getContent();

    expect($html)->not->toContain('Produk Nonaktif')
        ->and($html)->not->toContain('privat-ms04@example.com')
        ->and($html)->not->toContain('Nama Akun Privat')
        ->and($html)->not->toContain($inactive->id);
});

test('authenticated users can browse the same public catalog', function () {
    $profile = ms04Seller();
    $product = ms04Product($profile);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/index')
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id),
        );
});

test('catalog paginates twelve active products and preserves keyword query on page links', function () {
    $profile = ms04Seller();
    $category = Category::factory()->create();

    Product::factory()->count(13)->sequence(
        fn ($sequence) => [
            'name' => 'Pencarian Unik '.$sequence->index,
            'category_id' => $category->id,
            'created_at' => now()->subMinutes($sequence->index),
        ],
    )->create([
        'seller_id' => $profile->user_id,
        'status' => ProductStatus::Active,
    ]);
    ms04Product($profile, ['name' => 'Pencarian Unik Nonaktif', 'status' => ProductStatus::Inactive]);

    $first = $this->get(route('products.index', ['q' => 'Pencarian Unik']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('q', 'Pencarian Unik')
            ->has('products.data', 12)
            ->where('products.meta.current_page', 1)
            ->where('products.meta.last_page', 2)
            ->where('products.meta.total', 13),
        );

    $next = $first->inertiaProps('products.links.next');

    expect($next)->toBeString()
        ->and($next)->toContain('page=2')
        ->and($next)->toContain('q=Pencarian');

    $this->get(route('products.index', ['q' => 'Pencarian Unik', 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.meta.current_page', 2)
            ->where('products.meta.total', 13),
        );
});

test('keyword search matches active names and descriptions case-insensitively', function () {
    $profile = ms04Seller();
    $bayam = ms04Product($profile, ['name' => 'Bayam Organik']);
    $jagung = ms04Product($profile, [
        'name' => 'Produk Panen Pagi',
        'description' => 'Jagung manis dipanen pagi hari',
    ]);
    ms04Product($profile, ['name' => 'Bayam Nonaktif', 'status' => ProductStatus::Inactive]);

    $this->get(route('products.index', ['q' => 'bAyAm']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('q', 'bAyAm')
            ->has('products.data', 1)
            ->where('products.data.0.id', $bayam->id),
        );

    $this->get(route('products.index', ['q' => 'JAGUNG']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $jagung->id),
        );

    $this->get(route('products.index', ['q' => 'tidak-ada-yang-cocok']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('q', 'tidak-ada-yang-cocok')
            ->has('products.data', 0)
            ->where('products.meta.total', 0),
        );

    $this->get(route('products.index', ['q' => '   ']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('q', null)
            ->has('products.data', 2),
        );
});

test('keyword search treats sql wildcard characters literally', function () {
    $profile = ms04Seller();
    $percent = ms04Product($profile, ['name' => 'Diskon 50% Spesial']);
    ms04Product($profile, ['name' => 'Bayam Segar']);
    $underscore = ms04Product($profile, ['name' => 'Paket_Hemat']);

    $this->get(route('products.index', ['q' => '%']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $percent->id),
        );

    $this->get(route('products.index', ['q' => '_']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $underscore->id),
        );
});

test('catalog validates query fields and rejects unknown query parameters', function (array $query, array $errorFields) {
    $this->from(route('products.index'))
        ->get(route('products.index', $query))
        ->assertSessionHasErrors($errorFields);

    expect(true)->toBeTrue();
})->with([
    'keyword too long' => [['q' => str_repeat('a', 101)], ['q']],
    'keyword not string' => [['q' => ['bayam']], ['q']],
    'page zero' => [['page' => '0'], ['page']],
    'page not integer' => [['page' => 'dua'], ['page']],
    'unknown field' => [['status' => 'inactive'], ['status']],
]);

test('guests can view active product detail with public seller information only', function () {
    Storage::fake('public');
    Storage::disk('public')->put('products/bayam.png', 'image');
    $profile = ms04Seller();
    $product = ms04Product($profile, [
        'name' => 'Bayam Detail',
        'description' => 'Daun hijau segar',
        'price' => 7500,
        'unit' => 'kg',
        'stock' => 8,
    ]);

    $response = $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/show')
            ->where('product.id', $product->id)
            ->where('product.name', 'Bayam Detail')
            ->where('product.description', 'Daun hijau segar')
            ->where('product.price', 7500)
            ->where('product.unit', 'kg')
            ->where('product.stock', 8)
            ->where('product.is_orderable', true)
            ->where('product.image_url', Storage::disk('public')->url('products/bayam.png'))
            ->where('product.location', 'Semarang')
            ->where('product.category.name', 'Sayuran')
            ->where('product.seller.id', $profile->id)
            ->where('product.seller.seller_name', 'Kelompok Tani Makmur')
            ->where('product.seller.description', 'Sayuran segar harian')
            ->where('product.seller.contact', '081234567890')
            ->where('product.seller.location', 'Semarang')
            ->where('product.seller.profile_url', route('sellers.show', $profile))
            ->missing('product.seller.user_id')
            ->missing('product.seller.email')
            ->missing('product.seller.private_phone')
            ->missing('product.seller_id'),
        );

    $html = $response->getContent();

    expect($html)->not->toContain('privat-ms04@example.com')
        ->and($html)->not->toContain('Nama Akun Privat');
});

test('product detail reports zero stock as not orderable and handles missing seller profile', function () {
    $seller = User::factory()->create();
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => null,
        'stock' => 0,
        'status' => ProductStatus::Active,
    ]);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.is_orderable', false)
            ->where('product.category', null)
            ->where('product.seller', null),
        );
});

test('inactive products and unknown ids are not exposed on the public detail route', function () {
    $profile = ms04Seller();
    $inactive = ms04Product($profile, [
        'name' => 'Produk Rahasia Nonaktif',
        'status' => ProductStatus::Inactive,
    ]);

    $this->get(route('products.show', $inactive))
        ->assertNotFound()
        ->assertDontSee('Produk Rahasia Nonaktif');

    $this->get(route('products.show', '00000000-0000-7000-8000-000000000000'))
        ->assertNotFound();
});

test('catalog and detail hide active products from suspended seller profiles', function () {
    $profile = ms04Seller(['status' => SellerStatus::Suspended]);
    $product = ms04Product($profile, ['name' => 'Produk Seller Profil Suspended']);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 0)
            ->where('products.meta.total', 0),
        );

    $this->get(route('products.index', ['q' => 'Produk Seller Profil Suspended']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 0)
            ->where('products.meta.total', 0),
        );

    $this->get(route('products.show', $product))
        ->assertNotFound()
        ->assertDontSee('Produk Seller Profil Suspended');
});

test('catalog and detail hide active products from suspended seller accounts', function () {
    $profile = ms04Seller();
    $product = ms04Product($profile, ['name' => 'Produk Seller Akun Suspended']);
    $profile->user->status = UserStatus::Suspended;
    $profile->user->save();

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 0)
            ->where('products.meta.total', 0),
        );

    $this->get(route('products.show', $product))
        ->assertNotFound()
        ->assertDontSee('Produk Seller Akun Suspended');
});

test('catalog eager loads relations without n+1 queries', function () {
    $profile = ms04Seller();
    $category = Category::factory()->create();

    Product::factory()->count(6)->create([
        'seller_id' => $profile->user_id,
        'category_id' => $category->id,
        'status' => ProductStatus::Active,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $this->get(route('products.index'))->assertOk();
        $queryCount = count(DB::getQueryLog());
    } finally {
        DB::disableQueryLog();
    }

    expect($queryCount)->toBeLessThanOrEqual(6);
});
