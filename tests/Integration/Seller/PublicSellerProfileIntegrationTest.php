<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Enums\UserStatus;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests can view an active seller public profile and only active product data', function () {
    $seller = User::factory()->create([
        'name' => 'Pemilik Akun Privat',
        'email' => 'private-owner@example.com',
        'phone' => '081111111111',
    ]);
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Kelompok Tani Makmur',
        'description' => 'Sayuran segar harian',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'latitude' => -6.9932,
        'longitude' => 110.4203,
    ]);

    $activeProduct = Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Bayam Segar',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 12,
        'status' => ProductStatus::Active,
    ]);
    Product::factory()->inactive()->create([
        'seller_id' => $seller->id,
        'name' => 'Produk Lama',
    ]);
    $otherSeller = User::factory()->create();
    Product::factory()->create([
        'seller_id' => $otherSeller->id,
        'name' => 'Produk Seller Lain',
    ]);

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sellers/show')
            ->where('seller.id', $profile->id)
            ->where('seller.seller_name', 'Kelompok Tani Makmur')
            ->where('seller.description', 'Sayuran segar harian')
            ->where('seller.contact', '081234567890')
            ->where('seller.location', 'Semarang')
            ->where('seller.status', 'active')
            ->missing('seller.latitude')
            ->missing('seller.longitude')
            ->missing('seller.user_id')
            ->missing('seller.email')
            ->missing('seller.private_phone')
            ->has('products.data', 1)
            ->where('products.data.0.id', $activeProduct->id)
            ->where('products.data.0.name', 'Bayam Segar')
            ->where('products.data.0.price', 5000)
            ->where('products.data.0.unit', 'ikat')
            ->where('products.data.0.stock', 12),
        );

    $html = $this->get(route('sellers.show', $profile))->getContent();

    expect($html)->not->toContain('private-owner@example.com')
        ->and($html)->not->toContain('Pemilik Akun Privat')
        ->and($html)->not->toContain('Produk Lama')
        ->and($html)->not->toContain('Produk Seller Lain');
});

test('suspended and unknown seller profiles are not public', function () {
    $suspended = SellerProfile::factory()->suspended()->create();

    $this->get(route('sellers.show', $suspended))->assertNotFound();
    $this->get('/sellers/00000000-0000-7000-8000-000000000000')->assertNotFound();
});

test('suspended seller accounts are not public', function () {
    $seller = User::factory()->create([
        'status' => UserStatus::Suspended,
    ]);
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
    ]);

    $this->get(route('sellers.show', $profile))->assertNotFound();
});

test('seller public products are paginated by twelve', function () {
    $seller = User::factory()->create();
    $profile = SellerProfile::factory()->create(['user_id' => $seller->id]);

    Product::factory()->count(13)->create([
        'seller_id' => $seller->id,
        'status' => ProductStatus::Active,
    ]);

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 12)
            ->where('products.meta.total', 13),
        );

    $this->get(route('sellers.show', ['sellerProfile' => $profile, 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.meta.current_page', 2),
        );
});

test('seller public profile returns empty product list when no active products exist', function () {
    $profile = SellerProfile::factory()->create();

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sellers/show')
            ->has('products.data', 0),
        );
});
