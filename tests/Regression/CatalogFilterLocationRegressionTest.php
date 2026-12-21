<?php

declare(strict_types=1);

use App\Enums\CategoryStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function ms05RegressionSeller(?string $email = null): SellerProfile
{
    $seller = User::factory()->create([
        'name' => 'Akun Privat MS05',
        'email' => $email ?? fake()->unique()->safeEmail(),
    ]);

    return SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Kelompok Tani Regression MS05',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'status' => SellerStatus::Active,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms05RegressionProduct(SellerProfile $profile, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $profile->user_id,
        'category_id' => null,
        'name' => 'Produk Regression MS05',
        'description' => 'Deskripsi regression MS05',
        'price' => 12000,
        'unit' => 'kg',
        'stock' => 7,
        'location' => 'Semarang',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
        'status' => ProductStatus::Active,
    ], $overrides));
}

test('catalog and detail without filters keep the MS-04 public contract', function () {
    $profile = ms05RegressionSeller('privat-ms05-regression@example.com');
    $category = Category::factory()->create(['name' => 'Sayuran Regression MS05']);
    $product = ms05RegressionProduct($profile, [
        'category_id' => $category->id,
        'name' => 'Bayam Regression MS05',
    ]);
    ms05RegressionProduct($profile, [
        'category_id' => $category->id,
        'name' => 'Bayam Nonaktif Regression MS05',
        'status' => ProductStatus::Inactive,
    ]);

    $response = $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/index')
            ->where('q', null)
            ->where('filters.category_id', null)
            ->where('filters.min_price', null)
            ->where('filters.max_price', null)
            ->where('filters.address', null)
            ->where('filters.latitude', null)
            ->where('filters.longitude', null)
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id)
            ->where('products.data.0.distance_km', null)
            ->where('products.data.0.price', 12000)
            ->where('products.data.0.unit', 'kg')
            ->where('products.data.0.stock', 7)
            ->where('products.data.0.location', 'Semarang')
            ->where('products.data.0.seller_name', 'Kelompok Tani Regression MS05')
            ->missing('products.data.0.seller_id')
            ->missing('products.data.0.email'),
        );

    expect($response->getContent())->not->toContain('privat-ms05-regression@example.com');

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/show')
            ->where('product.id', $product->id)
            ->where('product.name', 'Bayam Regression MS05')
            ->where('product.price', 12000)
            ->where('product.location', 'Semarang')
            ->where('product.seller.seller_name', 'Kelompok Tani Regression MS05')
            ->where('product.seller.contact', '081234567890'),
        );
});

test('filtered location catalog keeps visibility rules for suspended sellers and inactive categories', function () {
    $profile = ms05RegressionSeller();
    $activeCategory = Category::factory()->create(['name' => 'Kategori Aktif MS05']);
    $inactiveCategory = Category::factory()->inactive()->create(['name' => 'Kategori Nonaktif MS05']);

    $visible = ms05RegressionProduct($profile, [
        'category_id' => $activeCategory->id,
        'name' => 'Produk Terlihat MS05',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ]);
    $inInactiveCategory = ms05RegressionProduct($profile, [
        'category_id' => $inactiveCategory->id,
        'name' => 'Produk Kategori Nonaktif MS05',
        'latitude' => '-7.0051',
        'longitude' => '110.4381',
    ]);

    $suspendedProfile = ms05RegressionSeller();
    $suspendedProfile->status = SellerStatus::Suspended;
    $suspendedProfile->save();
    ms05RegressionProduct($suspendedProfile, [
        'category_id' => $activeCategory->id,
        'name' => 'Produk Seller Suspended MS05',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ]);

    $suspendedAccountProfile = ms05RegressionSeller();
    $suspendedAccountProfile->user->status = UserStatus::Suspended;
    $suspendedAccountProfile->user->save();
    ms05RegressionProduct($suspendedAccountProfile, [
        'category_id' => $activeCategory->id,
        'name' => 'Produk Akun Suspended MS05',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ]);

    $response = $this->get(route('products.index', [
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ]))->assertOk();

    $products = $response->inertiaProps('products.data');

    expect(array_column($products, 'id'))->toBe([$visible->id, $inInactiveCategory->id])
        ->and(array_column($products, 'name'))->not->toContain('Produk Seller Suspended MS05')
        ->and(array_column($products, 'name'))->not->toContain('Produk Akun Suspended MS05');

    $this->get(route('products.show', $visible))->assertOk();
    $this->get(route('products.show', $inInactiveCategory))->assertOk();
});

test('product create, filter by location, and deactivate flow stays consistent', function () {
    Storage::fake('public');
    $profile = ms05RegressionSeller();
    $seller = $profile->user;
    $category = Category::factory()->create([
        'name' => 'Sayuran Product Flow MS05',
        'status' => CategoryStatus::Active,
    ]);
    $name = 'Seledri Filter MS05';

    $this->actingAs($seller)
        ->post(route('seller.products.store'), [
            'name' => $name,
            'description' => 'Seledri segar',
            'category_id' => $category->id,
            'price' => '15000',
            'unit' => 'ikat',
            'stock' => '9',
            'location' => 'Simpang Lima, Semarang',
            'latitude' => '-6.9903',
            'longitude' => '110.4229',
            'image' => productImageUpload(),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.products.index'));

    $product = Product::query()->where('name', $name)->firstOrFail();

    $this->get(route('products.index', [
        'q' => 'Seledri Filter MS05',
        'category_id' => $category->id,
        'min_price' => '10000',
        'max_price' => '20000',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id)
            ->where('products.data.0.price', 15000)
            ->where('products.data.0.unit', 'ikat')
            ->where('products.data.0.stock', 9)
            ->where('products.data.0.distance_km', 0)
            ->where('products.meta.total', 1),
        );

    $this->actingAs($seller)
        ->delete(route('seller.products.destroy', $product))
        ->assertRedirect(route('seller.products.index'));

    expect(Product::query()->whereKey($product->id)->exists())->toBeTrue()
        ->and($product->refresh()->status)->toBe(ProductStatus::Inactive);

    $this->get(route('products.index', [
        'q' => 'Seledri Filter MS05',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 0)
            ->where('products.meta.total', 0),
        );

    $this->get(route('products.show', $product))->assertNotFound();
});
