<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function ms07RegSeller(array $profileOverrides = []): SellerProfile
{
    $seller = User::factory()->create([
        'name' => 'Nama Pribadi Regression',
        'phone' => '081333333333',
    ]);

    return SellerProfile::factory()->create(array_merge([
        'user_id' => $seller->id,
        'seller_name' => 'Kelompok Tani Regression Komunikasi',
        'description' => 'Deskripsi usaha regression',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'status' => SellerStatus::Active,
    ], $profileOverrides));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms07RegProduct(SellerProfile $profile, array $overrides = []): Product
{
    $category = Category::query()->where('name', 'Sayuran Regression Komunikasi')->first();

    if (! $category instanceof Category) {
        $category = Category::factory()->create(['name' => 'Sayuran Regression Komunikasi']);
    }

    return Product::factory()->create(array_merge([
        'seller_id' => $profile->user_id,
        'category_id' => $category->id,
        'name' => 'Bayam Regression Komunikasi',
        'description' => 'Sayuran segar regression',
        'price' => 7500,
        'unit' => 'ikat',
        'stock' => 9,
        'location' => 'Semarang',
        'status' => ProductStatus::Active,
    ], $overrides));
}

test('product detail preserves its existing contract while adding a WhatsApp link', function () {
    $profile = ms07RegSeller();
    $product = ms07RegProduct($profile);
    $seller = User::query()->findOrFail($profile->user_id);

    $response = $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/show')
            ->where('product.id', $product->id)
            ->where('product.name', 'Bayam Regression Komunikasi')
            ->where('product.description', 'Sayuran segar regression')
            ->where('product.price', 7500)
            ->where('product.unit', 'ikat')
            ->where('product.stock', 9)
            ->where('product.is_orderable', true)
            ->where('product.image_url', null)
            ->where('product.location', 'Semarang')
            ->where('product.category.name', 'Sayuran Regression Komunikasi')
            ->where('product.seller.id', $profile->id)
            ->where('product.seller.seller_name', 'Kelompok Tani Regression Komunikasi')
            ->where('product.seller.description', 'Deskripsi usaha regression')
            ->where('product.seller.contact', '081234567890')
            ->where('product.seller.location', 'Semarang')
            ->where('product.seller.profile_url', route('sellers.show', $profile))
            ->where('product.seller.whatsapp_url', 'https://wa.me/6281234567890?text='
                .rawurlencode('Halo, saya ingin bertanya tentang Bayam Regression Komunikasi di SITANI.'))
            ->missing('product.seller.user_id')
            ->missing('product.seller.email'),
        );

    $html = $response->getContent();

    expect($html)->not->toContain((string) $seller->email)
        ->and($html)->not->toContain((string) $seller->name)
        ->and($html)->not->toContain('081333333333');
});

test('public seller profile preserves its contract and hides private seller data', function () {
    $profile = ms07RegSeller();
    $seller = User::query()->findOrFail($profile->user_id);
    $active = ms07RegProduct($profile);
    ms07RegProduct($profile, [
        'name' => 'Produk Nonaktif Regression Komunikasi',
        'status' => ProductStatus::Inactive,
    ]);

    $response = $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sellers/show')
            ->where('seller.id', $profile->id)
            ->where('seller.seller_name', 'Kelompok Tani Regression Komunikasi')
            ->where('seller.description', 'Deskripsi usaha regression')
            ->where('seller.contact', '081234567890')
            ->where('seller.location', 'Semarang')
            ->where('seller.status', 'active')
            ->where('seller.whatsapp_url', 'https://wa.me/6281234567890?text='
                .rawurlencode('Halo, saya ingin bertanya tentang produk Anda di SITANI.'))
            ->missing('seller.user_id')
            ->missing('seller.email')
            ->missing('seller.latitude')
            ->missing('seller.longitude')
            ->has('products.data', 1)
            ->where('products.data.0.id', $active->id)
            ->where('products.data.0.name', 'Bayam Regression Komunikasi')
            ->where('products.data.0.price', 7500)
            ->where('products.data.0.unit', 'ikat')
            ->where('products.data.0.stock', 9),
        );

    $html = $response->getContent();

    expect($html)->not->toContain((string) $seller->email)
        ->and($html)->not->toContain((string) $seller->name)
        ->and($html)->not->toContain('081333333333')
        ->and($html)->not->toContain('Produk Nonaktif Regression Komunikasi');
});

test('catalog and keyword search keep working after communication fields are added', function () {
    $profile = ms07RegSeller();
    $product = ms07RegProduct($profile, ['name' => 'Seledri Regression Komunikasi']);
    ms07RegProduct($profile, ['name' => 'Seledri Nonaktif Regression Komunikasi', 'status' => ProductStatus::Inactive]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/index')
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id)
            ->where('products.data.0.name', 'Seledri Regression Komunikasi'),
        );

    $this->get(route('products.index', ['q' => 'Seledri Regression Komunikasi']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id),
        );

    $this->get(route('products.index', ['q' => 'Nonaktif Regression Komunikasi']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));
});

test('seller profile update and restricted public access remain intact', function () {
    $profile = ms07RegSeller();
    $seller = User::query()->findOrFail($profile->user_id);
    $product = ms07RegProduct($profile);

    $this->actingAs($seller)
        ->patch(route('seller.profile.update'), [
            'seller_name' => 'Kelompok Tani Regression Diperbarui',
            'description' => 'Deskripsi baru',
            'contact' => '+6281234567899',
            'location' => 'Ungaran',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.profile.edit'));

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('seller.seller_name', 'Kelompok Tani Regression Diperbarui')
            ->where('seller.contact', '+6281234567899')
            ->where('seller.whatsapp_url', 'https://wa.me/6281234567899?text='
                .rawurlencode('Halo, saya ingin bertanya tentang produk Anda di SITANI.')),
        );

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.seller.contact', '+6281234567899')
            ->where('product.name', 'Bayam Regression Komunikasi'),
        );

    $suspended = ms07RegSeller(['status' => SellerStatus::Suspended]);
    $this->get(route('sellers.show', $suspended))->assertNotFound();

    $inactiveProduct = ms07RegProduct($profile, ['status' => ProductStatus::Inactive]);
    $this->get(route('products.show', $inactiveProduct))->assertNotFound();
});
