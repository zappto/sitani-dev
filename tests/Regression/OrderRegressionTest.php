<?php

declare(strict_types=1);

use App\Enums\CategoryStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function ms06RegSeller(): SellerProfile
{
    $seller = User::factory()->create();

    return SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Regression Pesanan',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'latitude' => '-6.9932',
        'longitude' => '110.4203',
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms06RegProduct(SellerProfile $profile, array $overrides = []): Product
{
    $category = Category::factory()->create([
        'name' => 'Sayuran Regression',
        'status' => CategoryStatus::Active,
    ]);

    return Product::factory()->create(array_merge([
        'seller_id' => $profile->user_id,
        'category_id' => $category->id,
        'name' => 'Bayam Regression',
        'description' => 'Sayuran segar',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 5,
        'location' => 'Semarang',
        'latitude' => '-6.9932',
        'longitude' => '110.4203',
        'status' => ProductStatus::Active,
    ], $overrides));
}

/**
 * @return array<string, mixed>
 */
function ms06RegOrderPayload(Product $product): array
{
    return [
        'product_id' => $product->id,
        'quantity' => '5',
        'notes' => null,
        'idempotency_key' => (string) Str::uuid7(),
    ];
}

test('catalog discovery and filters remain consistent while orders change stock', function () {
    $profile = ms06RegSeller();
    $product = ms06RegProduct($profile);
    $buyer = User::factory()->create();

    $this->get(route('products.index', [
        'q' => 'Bayam Regression',
        'category_id' => $product->category_id,
        'min_price' => '1000',
        'max_price' => '10000',
        'latitude' => '-6.9932',
        'longitude' => '110.4203',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/index')
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id)
            ->where('products.data.0.is_orderable', true)
            ->where('products.data.0.stock', 5)
            ->where('products.data.0.seller_name', 'Tani Regression Pesanan'),
        );

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms06RegOrderPayload($product))
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    expect($product->refresh()->stock)->toBe(0);

    $this->get(route('products.index', ['q' => 'Bayam Regression']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id)
            ->where('products.data.0.is_orderable', false)
            ->where('products.data.0.stock', 0),
        );

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/show')
            ->where('product.id', $product->id)
            ->where('product.is_orderable', false)
            ->where('product.seller.seller_name', 'Tani Regression Pesanan'),
        );

    $this->actingAs($buyer)
        ->patch(route('orders.cancel', $order))
        ->assertSessionHasNoErrors();

    $this->get(route('products.index', ['q' => 'Bayam Regression']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.is_orderable', true)
            ->where('products.data.0.stock', 5),
        );
});

test('product deactivation and public seller profile still work with order history present', function () {
    $profile = ms06RegSeller();
    $product = ms06RegProduct($profile);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms06RegOrderPayload($product))
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sellers/show')
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id),
        );

    $this->actingAs($profile->user)
        ->delete(route('seller.products.destroy', $product))
        ->assertRedirect(route('seller.products.index'));

    expect(Product::query()->whereKey($product->id)->exists())->toBeTrue()
        ->and($product->refresh()->status)->toBe(ProductStatus::Inactive);

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));

    $this->get(route('products.show', $product))->assertNotFound();

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.id', $order->id)
            ->where('order.status', 'pending')
            ->where('order.items.0.product_name', 'Bayam Regression')
            ->where('order.items.0.subtotal', 25000),
        );
});

test('existing account and order access boundaries remain strict', function () {
    $profile = ms06RegSeller();
    $product = ms06RegProduct($profile);
    $buyer = User::factory()->create();
    $stranger = User::factory()->create();
    $order = Order::factory()->create([
        'buyer_id' => $buyer->id,
        'seller_id' => $profile->user_id,
        'total_amount' => 10000,
        'status' => OrderStatus::Pending,
    ]);

    $this->get(route('orders.index'))->assertRedirect(route('login'));
    $this->get(route('orders.show', $order))->assertRedirect(route('login'));

    $this->actingAs($stranger)
        ->get(route('orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('orders.data', 0));

    $this->actingAs($stranger)
        ->get(route('orders.show', $order))
        ->assertForbidden();

    $this->actingAs($stranger)
        ->patch(route('orders.cancel', $order))
        ->assertForbidden();

    $this->actingAs($buyer)
        ->get(route('seller.orders.index'))
        ->assertForbidden();

    $this->actingAs($stranger)
        ->patch(route('seller.orders.update-status', $order), ['status' => 'accepted'])
        ->assertForbidden();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending)
        ->and($product->refresh()->stock)->toBe(5);
});
