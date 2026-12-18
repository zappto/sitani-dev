<?php

declare(strict_types=1);

use App\Enums\CategoryStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

function regressionSellerUser(): User
{
    $seller = User::factory()->create();
    SellerProfile::factory()->create(['user_id' => $seller->id]);

    return $seller;
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function regressionProductPayload(Category $category, array $overrides = []): array
{
    return array_merge([
        'name' => 'Produk Regression',
        'description' => 'Deskripsi regression',
        'category_id' => $category->id,
        'price' => '12000',
        'unit' => 'kg',
        'stock' => '7',
        'location' => 'Semarang',
        'latitude' => null,
        'longitude' => null,
    ], $overrides);
}

test('seller profile flows remain intact after product and category tables are added', function () {
    $seller = User::factory()->create([
        'name' => 'Nama Awal',
        'email' => 'regression-seller@example.com',
    ]);
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Kelompok Tani Awal',
        'status' => SellerStatus::Active,
    ]);

    $this->actingAs($seller)
        ->patch(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'regression-seller@example.com',
            'phone' => '081234567890',
            'address' => 'Semarang',
            'latitude' => '-6.9932',
            'longitude' => '110.4203',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $this->actingAs($seller)
        ->patch(route('seller.profile.update'), [
            'seller_name' => 'Kelompok Tani Baru',
            'description' => 'Sayuran segar',
            'contact' => '081234567890',
            'location' => 'Ungaran',
            'latitude' => '-7.0511',
            'longitude' => '110.5046',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.profile.edit'));

    $seller->refresh();
    $profile->refresh();

    expect($seller->name)->toBe('Nama Baru')
        ->and($seller->role)->toBe(UserRole::Buyer)
        ->and($seller->status)->toBe(UserStatus::Active)
        ->and($seller->isSeller())->toBeTrue()
        ->and($profile->seller_name)->toBe('Kelompok Tani Baru')
        ->and($profile->location)->toBe('Ungaran')
        ->and($profile->status)->toBe(SellerStatus::Active);
});

test('deactivated product stays in database but disappears from public seller profile', function () {
    $seller = regressionSellerUser();
    $profile = $seller->sellerProfile()->firstOrFail();
    $category = Category::factory()->create(['name' => 'Sayuran']);
    $ownProduct = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'name' => 'Produk Aktif Lalu Nonaktif',
        'status' => ProductStatus::Active,
    ]);
    $otherSeller = regressionSellerUser();
    Product::factory()->create([
        'seller_id' => $otherSeller->id,
        'category_id' => $category->id,
        'name' => 'Produk Seller Lain',
        'status' => ProductStatus::Active,
    ]);

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $ownProduct->id),
        );

    $this->actingAs($seller)
        ->delete(route('seller.products.destroy', $ownProduct))
        ->assertRedirect(route('seller.products.index'));

    expect(Product::query()->whereKey($ownProduct->id)->exists())->toBeTrue()
        ->and($ownProduct->refresh()->status)->toBe(ProductStatus::Inactive);

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));

    $html = $this->get(route('sellers.show', $profile))->getContent();

    expect($html)->not->toContain('Produk Aktif Lalu Nonaktif')
        ->and($html)->not->toContain('Produk Seller Lain');
});

test('product ownership and role boundaries remain enforced', function () {
    $seller = regressionSellerUser();
    $otherSeller = regressionSellerUser();
    $buyer = User::factory()->create();
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
    ]);

    expect(Gate::forUser($seller)->allows('update', $product))->toBeTrue()
        ->and(Gate::forUser($seller)->allows('delete', $product))->toBeTrue()
        ->and(Gate::forUser($otherSeller)->allows('update', $product))->toBeFalse()
        ->and(Gate::forUser($otherSeller)->allows('delete', $product))->toBeFalse();

    $this->get(route('seller.products.index'))->assertRedirect(route('login'));
    $this->get(route('admin.categories.index'))->assertRedirect(route('login'));

    $this->actingAs($buyer)
        ->get(route('seller.products.index'))
        ->assertForbidden();

    $this->actingAs($buyer)
        ->get(route('admin.categories.index'))
        ->assertForbidden();

    $this->actingAs($seller)
        ->get(route('admin.categories.index'))
        ->assertForbidden();

    $this->actingAs($otherSeller)
        ->get(route('seller.products.edit', $product))
        ->assertForbidden();

    $this->actingAs($otherSeller)
        ->delete(route('seller.products.destroy', $product))
        ->assertForbidden();

    expect($product->refresh()->status)->toBe(ProductStatus::Active);
});

test('inactive category does not remove existing active product from public profile', function () {
    $seller = regressionSellerUser();
    $profile = $seller->sellerProfile()->firstOrFail();
    $category = Category::factory()->inactive()->create(['name' => 'Kategori Lama']);
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'name' => 'Produk Kategori Lama',
        'status' => ProductStatus::Active,
    ]);

    expect($category->refresh()->status)->toBe(CategoryStatus::Inactive);

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id)
            ->where('products.data.0.name', 'Produk Kategori Lama'),
        );

    $this->actingAs($seller)
        ->patch(route('seller.products.update', $product), regressionProductPayload($category, [
            'name' => 'Produk Kategori Lama Diperbarui',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.products.edit', $product));

    expect($product->refresh()->name)->toBe('Produk Kategori Lama Diperbarui')
        ->and($product->category_id)->toBe($category->id);
});
