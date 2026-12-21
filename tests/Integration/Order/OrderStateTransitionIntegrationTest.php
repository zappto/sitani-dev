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

function ms06StateSeller(): User
{
    $seller = User::factory()->create();
    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Status',
    ]);

    return $seller;
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms06StateProduct(User $seller, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $seller->id,
        'name' => 'Produk Status',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 10,
        'status' => ProductStatus::Active,
    ], $overrides));
}

function ms06StatePlaceOrder(User $buyer, Product $product, int $quantity = 2): Order
{
    return app(CreateOrder::class)->handle(
        $buyer,
        new OrderData($product->id, $quantity, null, (string) Str::uuid7()),
    );
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms06StateStoredOrder(
    User $buyer,
    Product $product,
    OrderStatus $status,
    PaymentStatus $paymentStatus = PaymentStatus::Unpaid,
    array $overrides = [],
): Order {
    $order = Order::factory()->create(array_merge([
        'buyer_id' => $buyer->id,
        'seller_id' => $product->seller_id,
        'total_amount' => $product->price * 2,
        'status' => $status,
        'payment_status' => $paymentStatus,
        'idempotency_key' => (string) Str::uuid7(),
    ], $overrides));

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

test('seller can run the full pending to completed lifecycle with history', function () {
    $seller = ms06StateSeller();
    $product = ms06StateProduct($seller);
    $buyer = User::factory()->create();
    $order = ms06StatePlaceOrder($buyer, $product, 2);

    expect($product->refresh()->stock)->toBe(8);

    $steps = [
        ['accepted', OrderStatus::Accepted],
        ['processing', OrderStatus::Processing],
        ['ready_for_pickup', OrderStatus::ReadyForPickup],
        ['completed', OrderStatus::Completed],
    ];

    foreach ($steps as [$value, $expectedStatus]) {
        $this->actingAs($seller)
            ->from(route('seller.orders.show', $order))
            ->patch(route('seller.orders.update-status', $order), ['status' => $value])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('seller.orders.show', $order));

        expect($order->refresh()->status)->toBe($expectedStatus)
            ->and($product->refresh()->stock)->toBe(8);
    }

    $histories = $order->statusHistories()->with('changedBy')->orderBy('created_at')->orderBy('id')->get();

    expect($histories)->toHaveCount(5)
        ->and($histories->pluck('new_status')->all())->toBe([
            OrderStatus::Pending,
            OrderStatus::Accepted,
            OrderStatus::Processing,
            OrderStatus::ReadyForPickup,
            OrderStatus::Completed,
        ])
        ->and($histories->pluck('previous_status')->all())->toBe([
            null,
            OrderStatus::Pending,
            OrderStatus::Accepted,
            OrderStatus::Processing,
            OrderStatus::ReadyForPickup,
        ])
        ->and($histories->pluck('changed_by')->all())->toBe([
            $buyer->id,
            $seller->id,
            $seller->id,
            $seller->id,
            $seller->id,
        ]);

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.status', 'completed')
            ->where('order.status_label', 'Selesai')
            ->where('order.available_actions', [])
            ->has('order.histories', 5)
            ->where('order.histories.0.new_status', 'pending')
            ->where('order.histories.0.changed_by_name', $buyer->name)
            ->where('order.histories.4.new_status', 'completed')
            ->where('order.histories.4.changed_by_name', $seller->name)
            ->where('order.histories.4.note', null),
        );

    $this->actingAs($seller)
        ->from(route('seller.orders.show', $order))
        ->patch(route('seller.orders.update-status', $order), ['status' => 'cancelled'])
        ->assertSessionHasErrors('status');

    expect($order->refresh()->status)->toBe(OrderStatus::Completed)
        ->and($order->statusHistories()->count())->toBe(5)
        ->and($product->refresh()->stock)->toBe(8);
});

test('seller can complete directly from processing without ready for pickup', function () {
    $seller = ms06StateSeller();
    $product = ms06StateProduct($seller);
    $buyer = User::factory()->create();
    $order = ms06StatePlaceOrder($buyer, $product, 2);

    foreach (['accepted', 'processing', 'completed'] as $status) {
        $this->actingAs($seller)
            ->patch(route('seller.orders.update-status', $order), ['status' => $status])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('seller.orders.show', $order));
    }

    expect($order->refresh()->status)->toBe(OrderStatus::Completed)
        ->and($order->statusHistories()->count())->toBe(4)
        ->and($product->refresh()->stock)->toBe(8);
});

test('invalid seller status transitions are rejected without side effects', function (OrderStatus $from, string $target) {
    $seller = ms06StateSeller();
    $product = ms06StateProduct($seller);
    $buyer = User::factory()->create();
    $order = ms06StateStoredOrder($buyer, $product, $from);

    $this->actingAs($seller)
        ->from(route('seller.orders.show', $order))
        ->patch(route('seller.orders.update-status', $order), ['status' => $target])
        ->assertSessionHasErrors('status')
        ->assertRedirect(route('seller.orders.show', $order));

    expect($order->refresh()->status)->toBe($from)
        ->and($order->statusHistories()->count())->toBe(1)
        ->and($product->refresh()->stock)->toBe(10);
})->with([
    'pending to processing' => [OrderStatus::Pending, 'processing'],
    'pending to ready' => [OrderStatus::Pending, 'ready_for_pickup'],
    'pending to completed' => [OrderStatus::Pending, 'completed'],
    'pending to pending' => [OrderStatus::Pending, 'pending'],
    'accepted to accepted' => [OrderStatus::Accepted, 'accepted'],
    'accepted to rejected' => [OrderStatus::Accepted, 'rejected'],
    'accepted to ready' => [OrderStatus::Accepted, 'ready_for_pickup'],
    'accepted to completed' => [OrderStatus::Accepted, 'completed'],
    'processing to accepted' => [OrderStatus::Processing, 'accepted'],
    'processing to rejected' => [OrderStatus::Processing, 'rejected'],
    'processing to cancelled' => [OrderStatus::Processing, 'cancelled'],
    'ready to processing' => [OrderStatus::ReadyForPickup, 'processing'],
    'ready to rejected' => [OrderStatus::ReadyForPickup, 'rejected'],
    'ready to cancelled' => [OrderStatus::ReadyForPickup, 'cancelled'],
    'completed to cancelled' => [OrderStatus::Completed, 'cancelled'],
    'completed to processing' => [OrderStatus::Completed, 'processing'],
    'rejected to accepted' => [OrderStatus::Rejected, 'accepted'],
    'rejected to cancelled' => [OrderStatus::Rejected, 'cancelled'],
    'cancelled to accepted' => [OrderStatus::Cancelled, 'accepted'],
    'cancelled to pending' => [OrderStatus::Cancelled, 'pending'],
]);

test('seller status update validates status value and rejects unknown fields', function () {
    $seller = ms06StateSeller();
    $product = ms06StateProduct($seller);
    $buyer = User::factory()->create();
    $order = ms06StateStoredOrder($buyer, $product, OrderStatus::Pending);

    $this->actingAs($seller)
        ->from(route('seller.orders.show', $order))
        ->patch(route('seller.orders.update-status', $order), ['status' => 'unknown'])
        ->assertSessionHasErrors('status');

    $this->actingAs($seller)
        ->from(route('seller.orders.show', $order))
        ->patch(route('seller.orders.update-status', $order), [
            'status' => 'accepted',
            'total_amount' => 1,
        ])
        ->assertSessionHasErrors('total_amount');

    $this->actingAs($seller)
        ->from(route('seller.orders.show', $order))
        ->patch(route('seller.orders.update-status', $order), [])
        ->assertSessionHasErrors('status');

    expect($order->refresh()->status)->toBe(OrderStatus::Pending)
        ->and($order->statusHistories()->count())->toBe(1);
});

test('buyer cancel restores stock once from pending and accepted', function () {
    $seller = ms06StateSeller();
    $product = ms06StateProduct($seller);
    $buyer = User::factory()->create();
    $order = ms06StatePlaceOrder($buyer, $product, 3);

    expect($product->refresh()->stock)->toBe(7);

    $this->actingAs($buyer)
        ->from(route('orders.show', $order))
        ->patch(route('orders.cancel', $order))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('orders.show', $order));

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($product->refresh()->stock)->toBe(10)
        ->and($order->statusHistories()->count())->toBe(2);

    $latest = $order->statusHistories()->orderByDesc('created_at')->orderByDesc('id')->firstOrFail();

    expect($latest->previous_status)->toBe(OrderStatus::Pending)
        ->and($latest->new_status)->toBe(OrderStatus::Cancelled)
        ->and($latest->changed_by)->toBe($buyer->id)
        ->and($latest->created_at)->not->toBeNull();

    $this->actingAs($buyer)
        ->from(route('orders.show', $order))
        ->patch(route('orders.cancel', $order))
        ->assertSessionHasErrors('status');

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($product->refresh()->stock)->toBe(10)
        ->and($order->statusHistories()->count())->toBe(2);

    $productAccepted = ms06StateProduct($seller);
    $acceptedOrder = ms06StatePlaceOrder($buyer, $productAccepted, 2);

    $this->actingAs($seller)
        ->patch(route('seller.orders.update-status', $acceptedOrder), ['status' => 'accepted'])
        ->assertSessionHasNoErrors();

    $this->actingAs($buyer)
        ->patch(route('orders.cancel', $acceptedOrder))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('orders.show', $acceptedOrder));

    expect($acceptedOrder->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($productAccepted->refresh()->stock)->toBe(10)
        ->and($acceptedOrder->statusHistories()->count())->toBe(3);
});

test('buyer cannot cancel after processing or from terminal statuses', function (OrderStatus $status) {
    $seller = ms06StateSeller();
    $product = ms06StateProduct($seller);
    $buyer = User::factory()->create();
    $order = ms06StateStoredOrder($buyer, $product, $status);

    $this->actingAs($buyer)
        ->from(route('orders.show', $order))
        ->patch(route('orders.cancel', $order))
        ->assertSessionHasErrors('status')
        ->assertRedirect(route('orders.show', $order));

    expect($order->refresh()->status)->toBe($status)
        ->and($order->statusHistories()->count())->toBe(1)
        ->and($product->refresh()->stock)->toBe(10);
})->with([
    'processing' => [OrderStatus::Processing],
    'ready for pickup' => [OrderStatus::ReadyForPickup],
    'completed' => [OrderStatus::Completed],
    'rejected' => [OrderStatus::Rejected],
    'cancelled' => [OrderStatus::Cancelled],
]);

test('seller rejection and cancellation restore stock once', function () {
    $seller = ms06StateSeller();
    $product = ms06StateProduct($seller);
    $buyer = User::factory()->create();
    $rejectedOrder = ms06StatePlaceOrder($buyer, $product, 3);

    $this->actingAs($seller)
        ->from(route('seller.orders.show', $rejectedOrder))
        ->patch(route('seller.orders.update-status', $rejectedOrder), ['status' => 'rejected'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('seller.orders.show', $rejectedOrder));

    expect($rejectedOrder->refresh()->status)->toBe(OrderStatus::Rejected)
        ->and($product->refresh()->stock)->toBe(10)
        ->and($rejectedOrder->statusHistories()->count())->toBe(2);

    $this->actingAs($seller)
        ->from(route('seller.orders.show', $rejectedOrder))
        ->patch(route('seller.orders.update-status', $rejectedOrder), ['status' => 'cancelled'])
        ->assertSessionHasErrors('status');

    expect($product->refresh()->stock)->toBe(10)
        ->and($rejectedOrder->statusHistories()->count())->toBe(2);

    $cancelOrder = ms06StatePlaceOrder($buyer, $product, 2);

    expect($product->refresh()->stock)->toBe(8);

    $this->actingAs($seller)
        ->patch(route('seller.orders.update-status', $cancelOrder), ['status' => 'cancelled'])
        ->assertSessionHasNoErrors();

    expect($cancelOrder->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($product->refresh()->stock)->toBe(10);

    $acceptedOrder = ms06StatePlaceOrder($buyer, $product, 4);

    $this->actingAs($seller)
        ->patch(route('seller.orders.update-status', $acceptedOrder), ['status' => 'accepted'])
        ->assertSessionHasNoErrors();

    $this->actingAs($seller)
        ->patch(route('seller.orders.update-status', $acceptedOrder), ['status' => 'cancelled'])
        ->assertSessionHasNoErrors();

    expect($acceptedOrder->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($product->refresh()->stock)->toBe(10)
        ->and($acceptedOrder->statusHistories()->count())->toBe(3);
});

test('buyer cancel and seller status endpoints enforce ownership and roles', function () {
    $seller = ms06StateSeller();
    $product = ms06StateProduct($seller);
    $buyer = User::factory()->create();
    $otherBuyer = User::factory()->create();
    $otherSeller = ms06StateSeller();
    $suspendedSeller = User::factory()->create();
    SellerProfile::factory()->suspended()->create(['user_id' => $suspendedSeller->id]);
    $order = ms06StatePlaceOrder($buyer, $product, 2);

    $this->patch(route('orders.cancel', $order))->assertRedirect(route('login'));
    $this->patch(route('seller.orders.update-status', $order), ['status' => 'accepted'])
        ->assertRedirect(route('login'));

    $this->actingAs($otherBuyer)
        ->patch(route('orders.cancel', $order))
        ->assertForbidden();

    $this->actingAs($buyer)
        ->patch(route('seller.orders.update-status', $order), ['status' => 'accepted'])
        ->assertForbidden();

    $this->actingAs($seller)
        ->patch(route('orders.cancel', $order))
        ->assertForbidden();

    $this->actingAs($otherSeller)
        ->patch(route('seller.orders.update-status', $order), ['status' => 'accepted'])
        ->assertForbidden();

    $this->actingAs($suspendedSeller)
        ->patch(route('seller.orders.update-status', $order), ['status' => 'accepted'])
        ->assertForbidden();

    $this->actingAs($buyer)
        ->from(route('orders.show', $order))
        ->patch(route('orders.cancel', $order), ['status' => 'cancelled'])
        ->assertSessionHasErrors('status');

    expect($order->refresh()->status)->toBe(OrderStatus::Pending)
        ->and($product->refresh()->stock)->toBe(8);
});

test('order detail exposes server computed actions per role and status', function () {
    $seller = ms06StateSeller();
    $product = ms06StateProduct($seller);
    $buyer = User::factory()->create();

    $buyerActions = [
        'pending' => ['cancel'],
        'accepted' => ['cancel'],
        'processing' => [],
        'ready_for_pickup' => [],
        'completed' => [],
        'rejected' => [],
        'cancelled' => [],
    ];

    foreach ($buyerActions as $value => $expected) {
        $order = ms06StateStoredOrder($buyer, $product, OrderStatus::from($value));

        $this->actingAs($buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.available_actions', $expected),
            );
    }

    $sellerActions = [
        'pending' => ['accept', 'reject', 'cancel', 'mark_paid'],
        'accepted' => ['process', 'cancel', 'mark_paid'],
        'processing' => ['ready_for_pickup', 'complete', 'mark_paid'],
        'ready_for_pickup' => ['complete', 'mark_paid'],
        'completed' => ['mark_paid'],
        'rejected' => [],
        'cancelled' => [],
    ];

    foreach ($sellerActions as $value => $expected) {
        $order = ms06StateStoredOrder($buyer, $product, OrderStatus::from($value));

        $this->actingAs($seller)
            ->get(route('seller.orders.show', $order))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.available_actions', $expected),
            );
    }

    $paidOrder = ms06StateStoredOrder(
        $buyer,
        $product,
        OrderStatus::Processing,
        PaymentStatus::Paid,
    );

    $this->actingAs($seller)
        ->get(route('seller.orders.show', $paidOrder))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.available_actions', ['ready_for_pickup', 'complete', 'mark_unpaid']),
        );
});
