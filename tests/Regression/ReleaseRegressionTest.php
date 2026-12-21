<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function ms09RegressionSeller(): array
{
    $seller = User::factory()->create();
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Regresi Rilis',
        'contact' => '081234567890',
        'location' => 'Semarang',
    ]);
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Bayam Regresi Rilis',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 5,
        'location' => 'Semarang',
        'status' => ProductStatus::Active,
    ]);

    return [$seller, $profile, $product];
}

test('catalog discovery and whatsapp fields remain consistent', function () {
    [, $profile, $product] = ms09RegressionSeller();
    $buyer = User::factory()->create();

    $this->get(route('products.index', ['q' => 'Bayam Regresi Rilis']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/index', false)
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id)
            ->where('products.data.0.seller_name', 'Tani Regresi Rilis')
            ->where('products.data.0.is_orderable', true),
        );

    $this->actingAs($buyer)
        ->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/show', false)
            ->where('product.id', $product->id)
            ->where('product.can_report', true)
            ->where('product.seller.seller_name', 'Tani Regresi Rilis')
            ->where('product.seller.whatsapp_url', 'https://wa.me/6281234567890?text=Halo%2C%20saya%20ingin%20bertanya%20tentang%20Bayam%20Regresi%20Rilis%20di%20SITANI.')
            ->missing('product.seller.user_id'),
        );

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sellers/show', false)
            ->has('products.data', 1)
            ->where('seller.status', 'active'),
        );
});

test('order creation, notifications, status transitions, and stock stay consistent', function () {
    [$seller, , $product] = ms09RegressionSeller();
    $buyer = User::factory()->create();
    $key = (string) Str::uuid7();

    $this->actingAs($buyer)
        ->post(route('orders.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'notes' => 'Ambil sore',
            'idempotency_key' => $key,
        ])
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    expect($product->refresh()->stock)->toBe(3)
        ->and($order->total_amount)->toBe(10000)
        ->and($order->items()->sole()->product_name)->toBe('Bayam Regresi Rilis')
        ->and($seller->notifications()->count())->toBe(1)
        ->and($buyer->notifications()->count())->toBe(0);

    $this->actingAs($seller)
        ->patch(route('seller.orders.update-status', $order), ['status' => 'accepted'])
        ->assertSessionHasNoErrors();

    $this->actingAs($buyer)
        ->patch(route('orders.cancel', $order))
        ->assertSessionHasNoErrors();

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($product->refresh()->stock)->toBe(5)
        ->and($order->statusHistories()->count())->toBe(3)
        ->and($buyer->notifications()->count())->toBe(1)
        ->and($seller->notifications()->count())->toBe(2);

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('orders/show', false)
            ->where('order.status', 'cancelled')
            ->where('order.items.0.product_name', 'Bayam Regresi Rilis')
            ->where('order.items.0.subtotal', 10000),
        );
});

test('order and seller access boundaries remain strict', function () {
    [$seller, , $product] = ms09RegressionSeller();
    $buyer = User::factory()->create();
    $stranger = User::factory()->create();

    $this->get(route('dashboard'))->assertRedirect(route('login'));

    $this->actingAs($buyer)
        ->post(route('orders.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'notes' => null,
            'idempotency_key' => (string) Str::uuid7(),
        ])
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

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
        ->and($product->refresh()->stock)->toBe(4);
});

test('shared auth props remain allowlisted and admin dashboard still works', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'phone' => '081234567890',
        'address' => 'Jl. Merdeka No. 1',
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard', false)
            ->where('auth.user.name', $admin->name)
            ->where('auth.user.email', $admin->email)
            ->missing('auth.user.id')
            ->missing('auth.user.phone')
            ->missing('auth.user.address')
            ->where('unreadNotificationsCount', 0)
            ->has('summary.buyer')
            ->has('buyer_recent_orders')
            ->has('recent_notifications'),
        );

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard', false)
            ->where('summary.users', 1)
            ->where('summary.active_sellers', 0)
            ->where('summary.active_products', 0)
            ->where('summary.open_reports', 0),
        );
});
