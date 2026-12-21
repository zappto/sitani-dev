<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function ms09DashboardSeller(): User
{
    $seller = User::factory()->create();

    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Dashboard',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'status' => SellerStatus::Active,
    ]);

    return $seller;
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms09DashboardOrder(User $buyer, User $seller, array $overrides = []): Order
{
    return Order::factory()->create(array_merge([
        'buyer_id' => $buyer->id,
        'seller_id' => $seller->id,
        'total_amount' => 10000,
        'status' => OrderStatus::Pending,
        'payment_status' => PaymentStatus::Unpaid,
        'idempotency_key' => (string) Str::uuid7(),
    ], $overrides));
}

test('guests are redirected from dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('buyer dashboard summarizes own orders and limits recent orders', function () {
    $seller = ms09DashboardSeller();
    $buyer = User::factory()->create();
    $otherBuyer = User::factory()->create();
    $statuses = [
        OrderStatus::Pending,
        OrderStatus::Accepted,
        OrderStatus::Processing,
        OrderStatus::ReadyForPickup,
        OrderStatus::Completed,
        OrderStatus::Cancelled,
    ];

    $created = [];

    foreach ($statuses as $index => $status) {
        $created[] = ms09DashboardOrder($buyer, $seller, [
            'status' => $status,
            'order_number' => 'STN-DASH-'.$index,
            'created_at' => now()->subMinutes(10 - $index),
        ]);
    }

    ms09DashboardOrder($otherBuyer, $seller, [
        'status' => OrderStatus::Pending,
        'order_number' => 'STN-OTHER',
        'created_at' => now(),
    ]);

    $expectedRecent = collect($created)
        ->sortByDesc('created_at')
        ->take(5)
        ->pluck('id')
        ->values()
        ->all();

    $this->actingAs($buyer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard', false)
            ->where('summary.buyer.total_orders', 6)
            ->where('summary.buyer.active_orders', 4)
            ->where('summary.buyer.completed_orders', 1)
            ->where('summary.seller', null)
            ->has('buyer_recent_orders', 5)
            ->where('buyer_recent_orders.0.id', $expectedRecent[0])
            ->where('buyer_recent_orders.4.id', $expectedRecent[4])
            ->where('seller_recent_orders', [])
            ->where('recent_notifications', [])
            ->where('unreadNotificationsCount', 0)
            ->missing('buyer_recent_orders.0.buyer_id')
            ->missing('buyer_recent_orders.0.seller_id'),
        );

    $this->actingAs($buyer)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('buyer_recent_orders', fn ($orders): bool => collect($orders)->pluck('id')->all() === $expectedRecent),
        );
});

test('seller dashboard summarizes active products and incoming orders', function () {
    $seller = ms09DashboardSeller();
    $buyer = User::factory()->create();
    $otherSeller = ms09DashboardSeller();

    Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Bayam Aktif',
        'stock' => 5,
        'status' => ProductStatus::Active,
    ]);
    Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Cabai Habis',
        'stock' => 0,
        'status' => ProductStatus::Active,
    ]);
    Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Nonaktif',
        'stock' => 10,
        'status' => ProductStatus::Inactive,
    ]);
    Product::factory()->create([
        'seller_id' => $otherSeller->id,
        'name' => 'Produk Lain',
        'stock' => 0,
        'status' => ProductStatus::Active,
    ]);

    $sellerOrders = [];

    foreach ([
        [OrderStatus::Pending, 1],
        [OrderStatus::Pending, 2],
        [OrderStatus::Completed, 3],
        [OrderStatus::Processing, 4],
        [OrderStatus::Cancelled, 5],
        [OrderStatus::Rejected, 6],
    ] as [$status, $minute]) {
        $sellerOrders[] = ms09DashboardOrder($buyer, $seller, [
            'status' => $status,
            'order_number' => 'STN-SELLER-'.$minute,
            'created_at' => now()->subMinutes(20 - $minute),
        ]);
    }

    ms09DashboardOrder($buyer, $otherSeller, [
        'status' => OrderStatus::Pending,
        'order_number' => 'STN-OTHER-SELLER',
        'created_at' => now(),
    ]);

    $this->actingAs($seller)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard', false)
            ->where('summary.seller.active_products', 2)
            ->where('summary.seller.out_of_stock_products', 1)
            ->where('summary.seller.pending_orders', 2)
            ->where('summary.seller.total_orders', 6)
            ->has('seller_recent_orders', 5)
            ->where('seller_recent_orders.0.order_number', 'STN-SELLER-6')
            ->where('seller_recent_orders.0.counterparty_name', $buyer->name)
            ->where('buyer_recent_orders', [])
            ->missing('seller_recent_orders.0.buyer_id')
            ->missing('seller_recent_orders.0.seller_id'),
        );

    SellerProfile::query()->where('user_id', $seller->id)->update(['status' => SellerStatus::Suspended]);

    $this->actingAs($seller)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.seller', null)
            ->where('seller_recent_orders', []),
        );
});

test('dashboard shows only own recent notifications and exposes shared unread count', function () {
    $seller = ms09DashboardSeller();
    $buyer = User::factory()->create();
    $other = User::factory()->create();

    foreach (range(1, 4) as $index) {
        $this->travel(1)->minutes();
        $seller->notify(new NewOrderNotification(
            (string) Str::uuid7(),
            'STN-NOTIF-'.$index,
            'Produk '.$index,
            1000,
        ));
    }

    $other->notify(new NewOrderNotification(
        (string) Str::uuid7(),
        'STN-NOTIF-OTHER',
        'Produk Lain',
        1000,
    ));

    $this->actingAs($seller)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('recent_notifications', 3)
            ->where('recent_notifications.0.message', fn (string $message): bool => str_contains($message, 'STN-NOTIF-4'))
            ->where('recent_notifications.2.message', fn (string $message): bool => str_contains($message, 'STN-NOTIF-2'))
            ->where('unreadNotificationsCount', 4),
        );

    $this->actingAs($other)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('recent_notifications', 1)
            ->where('recent_notifications.0.message', fn (string $message): bool => str_contains($message, 'STN-NOTIF-OTHER'))
            ->where('unreadNotificationsCount', 1),
        );
});
