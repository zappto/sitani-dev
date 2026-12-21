<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function ms06ListSeller(): User
{
    $seller = User::factory()->create(['phone' => '081200000001']);
    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Daftar',
        'contact' => '081234567890',
        'location' => 'Semarang',
    ]);

    return $seller;
}

function ms06ListProduct(User $seller): Product
{
    return Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Produk Daftar',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 10,
        'status' => ProductStatus::Active,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms06ListOrder(User $buyer, Product $product, array $overrides = []): Order
{
    $order = Order::factory()->create(array_merge([
        'buyer_id' => $buyer->id,
        'seller_id' => $product->seller_id,
        'total_amount' => 10000,
        'status' => OrderStatus::Pending,
        'payment_status' => 'unpaid',
        'notes' => 'Catatan daftar',
        'idempotency_key' => (string) Str::uuid7(),
    ], $overrides));

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'quantity' => 2,
        'unit' => $product->unit,
        'price' => $product->price,
        'subtotal' => 10000,
    ]);

    OrderStatusHistory::factory()->create([
        'order_id' => $order->id,
        'previous_status' => null,
        'new_status' => $order->status,
        'changed_by' => $buyer->id,
        'note' => null,
    ]);

    return $order;
}

test('buyer index lists only own orders with filters and validation', function () {
    $seller = ms06ListSeller();
    $product = ms06ListProduct($seller);
    $buyer = User::factory()->create();
    $otherBuyer = User::factory()->create();

    $pending = ms06ListOrder($buyer, $product, [
        'status' => OrderStatus::Pending,
        'created_at' => now()->subMinutes(2),
    ]);
    $completed = ms06ListOrder($buyer, $product, [
        'status' => OrderStatus::Completed,
        'created_at' => now()->subMinute(),
    ]);
    $otherOrder = ms06ListOrder($otherBuyer, $product, [
        'status' => OrderStatus::Pending,
    ]);

    $this->actingAs($buyer)
        ->get(route('orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('orders/index')
            ->where('filters.status', null)
            ->has('status_options', 7)
            ->where('status_options.0.value', 'pending')
            ->where('status_options.0.label', 'Menunggu Konfirmasi')
            ->has('orders.data', 2)
            ->where('orders.meta.total', 2)
            ->where('orders.data.0.id', $completed->id)
            ->where('orders.data.0.order_number', $completed->order_number)
            ->where('orders.data.0.status_label', 'Selesai')
            ->where('orders.data.0.payment_status_label', 'Belum dibayar')
            ->where('orders.data.0.counterparty_name', 'Tani Daftar')
            ->where('orders.data.0.items.0.product_name', 'Produk Daftar')
            ->where('orders.data.0.items.0.subtotal', 10000)
            ->where('orders.data.1.id', $pending->id)
            ->missing('orders.data.0.buyer_id')
            ->missing('orders.data.0.seller_id')
            ->missing('orders.data.0.email'),
        );

    $this->actingAs($buyer)
        ->get(route('orders.index', ['status' => 'completed']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.status', 'completed')
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $completed->id),
        );

    $this->actingAs($buyer)
        ->get(route('orders.index', ['status' => 'rejected']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.status', 'rejected')
            ->has('orders.data', 0)
            ->where('orders.meta.total', 0),
        );

    $this->actingAs($buyer)
        ->get(route('orders.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('orders.data', 2)
            ->where('orders.meta.total', 2)
            ->missing('orders.data.2'),
        );

    expect($otherOrder->id)->not->toBe($pending->id);

    $this->actingAs($buyer)
        ->from(route('orders.index'))
        ->get(route('orders.index', ['status' => 'unknown']))
        ->assertSessionHasErrors('status');

    $this->actingAs($buyer)
        ->from(route('orders.index'))
        ->get(route('orders.index', ['foo' => 'bar']))
        ->assertSessionHasErrors('foo');

    $this->actingAs($buyer)
        ->from(route('orders.index'))
        ->get(route('orders.index', ['page' => '0']))
        ->assertSessionHasErrors('page');
});

test('buyer order index paginates twelve and preserves status filter in pagination links', function () {
    $seller = ms06ListSeller();
    $product = ms06ListProduct($seller);
    $buyer = User::factory()->create();

    for ($index = 0; $index < 13; $index++) {
        ms06ListOrder($buyer, $product, [
            'status' => OrderStatus::Completed,
            'created_at' => now()->subMinutes(20 - $index),
        ]);
    }

    $response = $this->actingAs($buyer)
        ->get(route('orders.index', ['status' => 'completed']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('orders.data', 12)
            ->where('orders.meta.current_page', 1)
            ->where('orders.meta.last_page', 2)
            ->where('orders.meta.total', 13),
        );

    $next = $response->inertiaProps('orders.links.next');

    expect($next)->toBeString()
        ->and($next)->toContain('status=completed')
        ->and($next)->toContain('page=2');

    $this->actingAs($buyer)
        ->get(route('orders.index', ['status' => 'completed', 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('orders.data', 1)
            ->where('orders.meta.current_page', 2),
        );
});

test('seller index lists only orders for their products and requires an active seller', function () {
    $this->get(route('seller.orders.index'))->assertRedirect(route('login'));

    $seller = ms06ListSeller();
    $otherSeller = ms06ListSeller();
    $product = ms06ListProduct($seller);
    $otherProduct = ms06ListProduct($otherSeller);
    $buyer = User::factory()->create([
        'name' => 'Pembeli Pertama',
        'phone' => '081299990000',
    ]);
    $otherBuyer = User::factory()->create(['name' => 'Pembeli Kedua']);

    $ownOrder = ms06ListOrder($buyer, $product, [
        'created_at' => now()->subMinutes(2),
    ]);
    ms06ListOrder($otherBuyer, $otherProduct);
    $cancelled = ms06ListOrder($buyer, $product, [
        'status' => OrderStatus::Cancelled,
        'created_at' => now()->subMinute(),
    ]);

    $this->actingAs($seller)
        ->get(route('seller.orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('seller/orders/index')
            ->where('filters.status', null)
            ->has('status_options', 7)
            ->has('orders.data', 2)
            ->where('orders.meta.total', 2)
            ->where('orders.data.0.id', $cancelled->id)
            ->where('orders.data.0.counterparty_name', 'Pembeli Pertama')
            ->where('orders.data.1.id', $ownOrder->id)
            ->missing('orders.data.0.buyer.email'),
        );

    $this->actingAs($seller)
        ->get(route('seller.orders.index', ['status' => 'cancelled']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.status', 'cancelled')
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $cancelled->id),
        );

    $suspendedSeller = User::factory()->create();
    SellerProfile::factory()->suspended()->create(['user_id' => $suspendedSeller->id]);

    $this->actingAs($buyer)
        ->get(route('seller.orders.index'))
        ->assertForbidden();

    $this->actingAs($suspendedSeller)
        ->get(route('seller.orders.index'))
        ->assertForbidden();
});

test('order detail access is scoped to the buyer or seller route owner', function () {
    $seller = ms06ListSeller();
    $otherSeller = ms06ListSeller();
    $product = ms06ListProduct($seller);
    $otherProduct = ms06ListProduct($otherSeller);
    $buyer = User::factory()->create(['phone' => '081277770000']);
    $otherBuyer = User::factory()->create();
    $order = ms06ListOrder($buyer, $product);
    $otherOrder = ms06ListOrder($otherBuyer, $otherProduct);

    $this->get(route('orders.show', $order))->assertRedirect(route('login'));
    $this->get(route('seller.orders.show', $order))->assertRedirect(route('login'));

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('orders/show')
            ->where('order.id', $order->id)
            ->where('order.seller.seller_name', 'Tani Daftar')
            ->where('order.seller.contact', '081234567890')
            ->where('order.seller.location', 'Semarang')
            ->where('order.buyer', null)
            ->where('order.available_actions', ['cancel'])
            ->where('order.histories.0.changed_by_name', $buyer->name),
        );

    $this->actingAs($buyer)
        ->get(route('orders.show', $otherOrder))
        ->assertForbidden();

    $this->actingAs($seller)
        ->get(route('orders.show', $order))
        ->assertForbidden();

    $this->actingAs($seller)
        ->get(route('seller.orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('seller/orders/show')
            ->where('order.id', $order->id)
            ->where('order.buyer.name', $buyer->name)
            ->where('order.buyer.phone', $buyer->phone)
            ->where('order.seller', null)
            ->where('order.available_actions', ['accept', 'reject', 'cancel', 'mark_paid']),
        );

    $this->actingAs($otherSeller)
        ->get(route('seller.orders.show', $order))
        ->assertForbidden();

    $this->actingAs($otherBuyer)
        ->get(route('seller.orders.show', $order))
        ->assertForbidden();

    $buyerHtml = $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->getContent();

    expect($buyerHtml)->not->toContain('081200000001')
        ->and($buyerHtml)->not->toContain('seller_id');
});

test('order lists keep a bounded query count with eager loading', function () {
    $seller = ms06ListSeller();
    $product = ms06ListProduct($seller);
    $buyer = User::factory()->create();

    for ($index = 0; $index < 6; $index++) {
        ms06ListOrder($buyer, $product);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $this->actingAs($buyer)
            ->get(route('orders.index'))
            ->assertOk();
        $buyerQueries = count(DB::getQueryLog());

        DB::flushQueryLog();

        $this->actingAs($seller)
            ->get(route('seller.orders.index'))
            ->assertOk();
        $sellerQueries = count(DB::getQueryLog());
    } finally {
        DB::disableQueryLog();
    }

    expect($buyerQueries)->toBeLessThanOrEqual(10)
        ->and($sellerQueries)->toBeLessThanOrEqual(10);
});
