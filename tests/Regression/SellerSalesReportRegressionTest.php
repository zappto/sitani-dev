<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function ms12RegSeller(): User
{
    $seller = User::factory()->create();

    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Regresi Laporan',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'status' => SellerStatus::Active,
    ]);

    return $seller;
}

function ms12RegProduct(User $seller): Product
{
    return Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Bayam Regresi Laporan',
        'description' => 'Sayuran segar',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 10,
        'location' => 'Semarang',
        'status' => ProductStatus::Active,
    ]);
}

test('completed order flow updates seller report and cancelled order restores stock without revenue', function () {
    $seller = ms12RegSeller();
    $product = ms12RegProduct($seller);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->post(route('orders.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'notes' => null,
            'idempotency_key' => (string) Str::uuid7(),
        ])
        ->assertSessionHasNoErrors();

    $completedOrder = Order::query()->sole();

    foreach ([OrderStatus::Accepted, OrderStatus::Processing, OrderStatus::Completed] as $status) {
        $this->actingAs($seller)
            ->patch(route('seller.orders.update-status', $completedOrder), ['status' => $status->value])
            ->assertSessionHasNoErrors();
    }

    expect($product->refresh()->stock)->toBe(8)
        ->and($completedOrder->refresh()->status)->toBe(OrderStatus::Completed);

    $this->actingAs($buyer)
        ->post(route('orders.store'), [
            'product_id' => $product->id,
            'quantity' => 3,
            'notes' => null,
            'idempotency_key' => (string) Str::uuid7(),
        ])
        ->assertSessionHasNoErrors();

    $cancelledOrder = Order::query()
        ->whereKeyNot($completedOrder->id)
        ->sole();

    expect($product->refresh()->stock)->toBe(5);

    $this->actingAs($buyer)
        ->patch(route('orders.cancel', $cancelledOrder))
        ->assertSessionHasNoErrors();

    expect($cancelledOrder->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($product->refresh()->stock)->toBe(8);

    $this->actingAs($seller)
        ->get(route('seller.reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('seller/reports/index', false)
            ->where('summary.revenue', 10000)
            ->where('summary.total_orders', 2)
            ->where('summary.completed_orders', 1)
            ->has('top_products', 1)
            ->where('top_products.0.product_name', 'Bayam Regresi Laporan')
            ->where('top_products.0.unit', 'ikat')
            ->where('top_products.0.quantity_sold', 2)
            ->where('top_products.0.revenue', 10000),
        );

    $this->actingAs($seller)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard', false)
            ->where('summary.seller.total_orders', 2)
            ->where('summary.seller.pending_orders', 0)
            ->where('summary.seller.active_products', 1),
        );
});

test('seller report stays isolated between sellers and denies non sellers', function () {
    $sellerA = ms12RegSeller();
    $sellerB = ms12RegSeller();
    $productA = ms12RegProduct($sellerA);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->post(route('orders.store'), [
            'product_id' => $productA->id,
            'quantity' => 1,
            'notes' => null,
            'idempotency_key' => (string) Str::uuid7(),
        ])
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    foreach ([OrderStatus::Accepted, OrderStatus::Processing, OrderStatus::Completed] as $status) {
        $this->actingAs($sellerA)
            ->patch(route('seller.orders.update-status', $order), ['status' => $status->value])
            ->assertSessionHasNoErrors();
    }

    $this->actingAs($sellerB)
        ->get(route('seller.reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.revenue', 0)
            ->where('summary.total_orders', 0)
            ->where('summary.completed_orders', 0)
            ->where('top_products', []),
        );

    $this->actingAs($sellerB)
        ->from(route('seller.reports.index'))
        ->get(route('seller.reports.index', ['seller_id' => $sellerA->id]))
        ->assertSessionHasErrors('seller_id')
        ->assertRedirect(route('seller.reports.index'));

    $this->actingAs($buyer)
        ->get(route('seller.reports.index'))
        ->assertForbidden();
});

test('guests are redirected from seller report in regression flow', function () {
    $this->get(route('seller.reports.index'))->assertRedirect(route('login'));
});
