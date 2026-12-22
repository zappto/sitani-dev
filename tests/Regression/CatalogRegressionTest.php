<?php

declare(strict_types=1);

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function catalogRegressionSeller(): SellerProfile
{
    $seller = User::factory()->create();

    return SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Kelompok Tani Regression',
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function catalogRegressionProductPayload(Category $category, array $overrides = []): array
{
    return array_merge([
        'name' => 'Produk Regression Katalog',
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

test('public seller profile keeps its existing product summary contract', function () {
    $profile = catalogRegressionSeller();
    $category = Category::factory()->create();
    $active = Product::factory()->create([
        'seller_id' => $profile->user_id,
        'category_id' => $category->id,
        'name' => 'Produk Seller Publik',
        'status' => ProductStatus::Active,
    ]);
    Product::factory()->create([
        'seller_id' => $profile->user_id,
        'category_id' => $category->id,
        'name' => 'Produk Seller Nonaktif',
        'status' => ProductStatus::Inactive,
    ]);

    $response = $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sellers/show')
            ->has('products.data', 1)
            ->where('products.data.0.id', $active->id)
            ->where('products.data.0.name', 'Produk Seller Publik')
            ->where('products.data.0.price', $active->price)
            ->where('products.data.0.unit', $active->unit)
            ->where('products.data.0.stock', $active->stock),
        );

    $productSummary = $response->inertiaProps('products.data.0');

    expect(array_keys($productSummary))->toEqualCanonicalizing([
        'id',
        'name',
        'price',
        'unit',
        'stock',
        'image_url',
        'rating_average',
        'rating_count',
    ]);
});

test('product management still creates and deactivates products consistently across public pages', function () {
    Storage::fake('public');
    $profile = catalogRegressionSeller();
    $seller = $profile->user;
    $category = Category::factory()->create(['name' => 'Sayuran']);
    $name = 'Seledri Regression Unik';

    $this->actingAs($seller)
        ->post(route('seller.products.store'), catalogRegressionProductPayload($category, [
            'name' => $name,
            'image' => productImageUpload(),
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.products.index'));

    $product = Product::query()->where('name', $name)->firstOrFail();
    $detailUrl = route('products.show', $product);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id)
            ->where('products.data.0.name', $name),
        );

    $this->get(route('products.index', ['q' => 'Seledri Regression']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id),
        );

    $this->get($detailUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/show')
            ->where('product.id', $product->id)
            ->where('product.seller.seller_name', 'Kelompok Tani Regression'),
        );

    $this->actingAs($seller)
        ->delete(route('seller.products.destroy', $product))
        ->assertRedirect(route('seller.products.index'));

    expect(Product::query()->whereKey($product->id)->exists())->toBeTrue()
        ->and($product->refresh()->status)->toBe(ProductStatus::Inactive);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));

    $this->get(route('products.index', ['q' => 'Seledri Regression']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));

    $this->get($detailUrl)->assertNotFound();

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));

    $this->get(route('sellers.show', $profile))
        ->assertDontSee($name);
});

test('home redirects guests and authenticated users to the public catalog', function () {
    $profile = catalogRegressionSeller();
    $product = Product::factory()->create([
        'seller_id' => $profile->user_id,
        'category_id' => Category::factory()->create()->id,
        'status' => ProductStatus::Active,
    ]);
    $user = User::factory()->create();

    $this->get(route('home'))->assertRedirect(route('products.index'));
    $this->get(route('products.index'))->assertOk();
    $this->get(route('products.show', $product))->assertOk();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertRedirect(route('products.index'));
});

test('inactive category does not hide an active product from catalog or detail', function () {
    $profile = catalogRegressionSeller();
    $inactiveCategory = Category::factory()->inactive()->create(['name' => 'Kategori Lama']);
    $product = Product::factory()->create([
        'seller_id' => $profile->user_id,
        'category_id' => $inactiveCategory->id,
        'name' => 'Produk Kategori Lama',
        'status' => ProductStatus::Active,
    ]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id)
            ->where('products.data.0.category.name', 'Kategori Lama'),
        );

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.category.name', 'Kategori Lama'),
        );
});
