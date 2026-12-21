<?php

declare(strict_types=1);

use App\Actions\Order\CreateOrder;
use App\Data\OrderData;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function ms06PaySeller(): User
{
    $seller = User::factory()->create();
    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Pembayaran',
        'contact' => '081234567890',
        'location' => 'Semarang',
    ]);

    return $seller;
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms06PayProduct(User $seller, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $seller->id,
        'name' => 'Bayam Lama',
        'description' => 'Produk asli',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 5,
        'location' => 'Semarang',
        'status' => ProductStatus::Active,
    ], $overrides));
}

function ms06PayPlaceOrder(User $buyer, Product $product, int $quantity = 2, ?string $notes = null): Order
{
    return app(CreateOrder::class)->handle(
        $buyer,
        new OrderData($product->id, $quantity, $notes, (string) Str::uuid7()),
    );
}

function ms06PayStoredOrder(User $buyer, Product $product, OrderStatus $status): Order
{
    $order = Order::factory()->create([
        'buyer_id' => $buyer->id,
        'seller_id' => $product->seller_id,
        'total_amount' => $product->price * 2,
        'status' => $status,
        'payment_status' => PaymentStatus::Unpaid,
        'idempotency_key' => (string) Str::uuid7(),
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'quantity' => 2,
        'unit' => $product->unit,
        'price' => $product->price,
        'subtotal' => $product->price * 2,
    ]);

    OrderStatusHistory::factory()->create([
        'order_id' => $order->id,
        'previous_status' => null,
        'new_status' => $status,
        'changed_by' => $buyer->id,
        'note' => null,
    ]);

    return $order;
}

test('seller can record payment status without changing order status and buyer sees it', function () {
    $seller = ms06PaySeller();
    $product = ms06PayProduct($seller);
    $buyer = User::factory()->create();
    $otherSeller = ms06PaySeller();
    $order = ms06PayPlaceOrder($buyer, $product, 2);

    $this->patch(route('seller.orders.update-payment', $order), ['payment_status' => 'paid'])
        ->assertRedirect(route('login'));

    $this->actingAs($seller)
        ->from(route('seller.orders.show', $order))
        ->patch(route('seller.orders.update-payment', $order), ['payment_status' => 'paid'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.orders.show', $order));

    expect($order->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->statusHistories()->count())->toBe(1)
        ->and($product->refresh()->stock)->toBe(3);

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.payment_status', 'paid')
            ->where('order.payment_status_label', 'Sudah dibayar')
            ->where('order.status', 'pending')
            ->where('order.available_actions', ['cancel']),
        );

    $this->actingAs($seller)
        ->get(route('seller.orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.payment_status', 'paid')
            ->where('order.available_actions', ['accept', 'reject', 'cancel', 'mark_unpaid']),
        );

    $this->actingAs($seller)
        ->patch(route('seller.orders.update-payment', $order), ['payment_status' => 'unpaid'])
        ->assertSessionHasNoErrors();

    expect($order->refresh()->payment_status)->toBe(PaymentStatus::Unpaid);

    $this->actingAs($seller)
        ->from(route('seller.orders.show', $order))
        ->patch(route('seller.orders.update-payment', $order), ['payment_status' => 'unknown'])
        ->assertSessionHasErrors('payment_status');

    $this->actingAs($seller)
        ->from(route('seller.orders.show', $order))
        ->patch(route('seller.orders.update-payment', $order), [
            'payment_status' => 'paid',
            'status' => 'completed',
        ])
        ->assertSessionHasErrors('status');

    expect($order->refresh()->payment_status)->toBe(PaymentStatus::Unpaid)
        ->and($order->status)->toBe(OrderStatus::Pending);

    $this->actingAs($buyer)
        ->patch(route('seller.orders.update-payment', $order), ['payment_status' => 'paid'])
        ->assertForbidden();

    $this->actingAs($otherSeller)
        ->patch(route('seller.orders.update-payment', $order), ['payment_status' => 'paid'])
        ->assertForbidden();
});

test('payment status is rejected for rejected and cancelled orders but allowed for completed orders', function () {
    $seller = ms06PaySeller();
    $product = ms06PayProduct($seller);
    $buyer = User::factory()->create();

    foreach ([OrderStatus::Rejected, OrderStatus::Cancelled] as $status) {
        $order = ms06PayStoredOrder($buyer, $product, $status);

        $this->actingAs($seller)
            ->from(route('seller.orders.show', $order))
            ->patch(route('seller.orders.update-payment', $order), ['payment_status' => 'paid'])
            ->assertSessionHasErrors('payment_status');

        expect($order->refresh()->payment_status)->toBe(PaymentStatus::Unpaid);
    }

    $completed = ms06PayStoredOrder($buyer, $product, OrderStatus::Completed);

    $this->actingAs($seller)
        ->patch(route('seller.orders.update-payment', $completed), ['payment_status' => 'paid'])
        ->assertSessionHasNoErrors();

    expect($completed->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($completed->status)->toBe(OrderStatus::Completed);
});

test('order snapshots survive product edits and deactivation while order stays processable', function () {
    $seller = ms06PaySeller();
    $product = ms06PayProduct($seller);
    $categoryId = $product->category_id;
    $buyer = User::factory()->create();
    $order = ms06PayPlaceOrder($buyer, $product, 2, 'Ambil sore');

    expect($product->refresh()->stock)->toBe(3);

    $this->actingAs($seller)
        ->patch(route('seller.products.update', $product), [
            'name' => 'Bayam Baru',
            'description' => 'Produk diubah',
            'category_id' => $categoryId,
            'price' => '9000',
            'unit' => 'kg',
            'stock' => '3',
            'location' => 'Ungaran',
            'latitude' => null,
            'longitude' => null,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.products.edit', $product));

    $this->actingAs($seller)
        ->delete(route('seller.products.destroy', $product))
        ->assertRedirect(route('seller.products.index'));

    expect($product->refresh()->status)->toBe(ProductStatus::Inactive);

    $this->get(route('products.index', ['q' => 'Bayam Baru']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));

    $this->get(route('products.show', $product))->assertNotFound();

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.total_amount', 10000)
            ->where('order.notes', 'Ambil sore')
            ->where('order.items.0.product_name', 'Bayam Lama')
            ->where('order.items.0.unit', 'ikat')
            ->where('order.items.0.price', 5000)
            ->where('order.items.0.subtotal', 10000),
        );

    foreach (['accepted', 'processing', 'completed'] as $status) {
        $this->actingAs($seller)
            ->patch(route('seller.orders.update-status', $order), ['status' => $status])
            ->assertSessionHasNoErrors();
    }

    expect($order->refresh()->status)->toBe(OrderStatus::Completed)
        ->and($order->items()->firstOrFail()->product_name)->toBe('Bayam Lama');

    $this->actingAs($buyer)
        ->get(route('orders.index', ['status' => 'completed']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $order->id)
            ->where('orders.data.0.items.0.product_name', 'Bayam Lama')
            ->where('orders.data.0.items.0.subtotal', 10000),
        );

    $this->actingAs($buyer)
        ->get(route('orders.index', ['status' => 'rejected']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('orders.data', 0));

    $this->actingAs($seller)
        ->get(route('seller.orders.index', ['status' => 'completed']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $order->id),
        );

    $this->actingAs($buyer)
        ->from(route('orders.create', $product))
        ->post(route('orders.store'), [
            'product_id' => $product->id,
            'quantity' => '1',
            'notes' => null,
            'idempotency_key' => (string) Str::uuid7(),
        ])
        ->assertSessionHasErrors('product_id');
});

test('cancelling an order for a deactivated product still restores stock', function () {
    $seller = ms06PaySeller();
    $product = ms06PayProduct($seller);
    $buyer = User::factory()->create();
    $order = ms06PayPlaceOrder($buyer, $product, 2);

    expect($product->refresh()->stock)->toBe(3);

    $this->actingAs($seller)
        ->delete(route('seller.products.destroy', $product))
        ->assertRedirect(route('seller.products.index'));

    expect($product->refresh()->status)->toBe(ProductStatus::Inactive);

    $this->actingAs($buyer)
        ->patch(route('orders.cancel', $order))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('orders.show', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($product->refresh()->stock)->toBe(5)
        ->and($product->status)->toBe(ProductStatus::Inactive);
});
