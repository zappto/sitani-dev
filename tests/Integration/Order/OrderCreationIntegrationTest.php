<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function ms06CreationSeller(): User
{
    $seller = User::factory()->create();
    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Kelompok Tani MS06',
        'contact' => '081234567890',
        'location' => 'Semarang',
    ]);

    return $seller;
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms06CreationProduct(User $seller, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $seller->id,
        'name' => 'Bayam MS06',
        'description' => 'Sayuran segar MS06',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 10,
        'location' => 'Semarang',
        'status' => ProductStatus::Active,
    ], $overrides));
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function ms06OrderPayload(Product $product, array $overrides = []): array
{
    return array_merge([
        'product_id' => $product->id,
        'quantity' => '2',
        'notes' => 'Ambil di rumah penjual',
        'idempotency_key' => (string) Str::uuid7(),
    ], $overrides);
}

test('buyer creates an order with snapshot, stock deduction, history, and idempotency', function () {
    Storage::fake('public');
    $seller = ms06CreationSeller();
    $product = ms06CreationProduct($seller);
    $buyer = User::factory()->create();
    $key = (string) Str::uuid7();

    $response = $this->actingAs($buyer)
        ->post(route('orders.store'), ms06OrderPayload($product, [
            'quantity' => '3',
            'notes' => '  Ambil sore hari  ',
            'idempotency_key' => $key,
        ]));

    $order = Order::query()->sole();

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('orders.show', $order));

    expect($order->order_number)->toStartWith('STN-')
        ->and($order->buyer_id)->toBe($buyer->id)
        ->and($order->seller_id)->toBe($seller->id)
        ->and($order->total_amount)->toBe(15000)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->payment_status)->toBe(PaymentStatus::Unpaid)
        ->and($order->notes)->toBe('Ambil sore hari')
        ->and($order->idempotency_key)->toBe($key)
        ->and($product->refresh()->stock)->toBe(7)
        ->and($order->items)->toHaveCount(1)
        ->and($order->items[0]->product_id)->toBe($product->id)
        ->and($order->items[0]->product_name)->toBe('Bayam MS06')
        ->and($order->items[0]->quantity)->toBe(3)
        ->and($order->items[0]->unit)->toBe('ikat')
        ->and($order->items[0]->price)->toBe(5000)
        ->and($order->items[0]->subtotal)->toBe(15000)
        ->and($order->statusHistories)->toHaveCount(1)
        ->and($order->statusHistories[0]->previous_status)->toBeNull()
        ->and($order->statusHistories[0]->new_status)->toBe(OrderStatus::Pending)
        ->and($order->statusHistories[0]->changed_by)->toBe($buyer->id)
        ->and($order->statusHistories[0]->note)->toBeNull();

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('orders/show')
            ->where('order.id', $order->id)
            ->where('order.order_number', $order->order_number)
            ->where('order.status', 'pending')
            ->where('order.status_label', 'Menunggu Konfirmasi')
            ->where('order.payment_status', 'unpaid')
            ->where('order.total_amount', 15000)
            ->where('order.notes', 'Ambil sore hari')
            ->where('order.items.0.product_name', 'Bayam MS06')
            ->where('order.items.0.subtotal', 15000)
            ->where('order.histories.0.new_status', 'pending')
            ->where('order.available_actions', ['cancel'])
            ->missing('order.buyer_id')
            ->missing('order.seller_id'),
        );
});

test('checkout page renders active orderable product and idempotency key', function () {
    $seller = ms06CreationSeller();
    $product = ms06CreationProduct($seller);
    $buyer = User::factory()->create();

    $response = $this->actingAs($buyer)
        ->get(route('orders.create', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('orders/create')
            ->where('product.id', $product->id)
            ->where('product.name', 'Bayam MS06')
            ->where('product.price', 5000)
            ->where('product.unit', 'ikat')
            ->where('product.stock', 10)
            ->where('idempotency_key', fn (mixed $key): bool => is_string($key) && Str::isUuid($key)),
        );

    expect($response->inertiaProps('idempotency_key'))->toBeString();
});

test('checkout page redirects guests to login and hides unavailable products', function () {
    $seller = ms06CreationSeller();
    $product = ms06CreationProduct($seller);
    $inactive = ms06CreationProduct($seller, ['status' => ProductStatus::Inactive]);
    $empty = ms06CreationProduct($seller, ['stock' => 0]);

    $this->get(route('orders.create', $product))->assertRedirect(route('login'));

    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->get(route('orders.create', $inactive))
        ->assertNotFound();

    $this->actingAs($buyer)
        ->get(route('orders.create', $empty))
        ->assertRedirect(route('products.show', $empty))
        ->assertSessionHasNoErrors();
});

test('order creation rejects invalid fields without persisting orders or changing stock', function (array $overrides, array $errorFields) {
    $seller = ms06CreationSeller();
    $product = ms06CreationProduct($seller);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->from(route('orders.create', $product))
        ->post(route('orders.store'), ms06OrderPayload($product, $overrides))
        ->assertSessionHasErrors($errorFields)
        ->assertRedirect(route('orders.create', $product));

    expect(Order::query()->count())->toBe(0)
        ->and($product->refresh()->stock)->toBe(10);
})->with([
    'missing product' => [['product_id' => ''], ['product_id']],
    'invalid product uuid' => [['product_id' => 'bukan-uuid'], ['product_id']],
    'unknown product' => [['product_id' => '00000000-0000-7000-8000-000000000000'], ['product_id']],
    'missing quantity' => [['quantity' => ''], ['quantity']],
    'zero quantity' => [['quantity' => '0'], ['quantity']],
    'negative quantity' => [['quantity' => '-2'], ['quantity']],
    'non integer quantity' => [['quantity' => '2.5'], ['quantity']],
    'quantity over max' => [['quantity' => '1000001'], ['quantity']],
    'quantity over stock' => [['quantity' => '11'], ['quantity']],
    'notes too long' => [['notes' => str_repeat('a', 501)], ['notes']],
    'missing idempotency key' => [['idempotency_key' => ''], ['idempotency_key']],
    'invalid idempotency key' => [['idempotency_key' => 'not-a-uuid'], ['idempotency_key']],
    'unknown status field' => [['status' => 'completed'], ['status']],
    'unknown seller field' => [['seller_id' => '00000000-0000-7000-8000-000000000000'], ['seller_id']],
    'unknown total field' => [['total_amount' => '1'], ['total_amount']],
]);

test('order creation rejects inactive products and inactive sellers', function () {
    Storage::fake('public');
    $seller = ms06CreationSeller();
    $inactiveProduct = ms06CreationProduct($seller, ['status' => ProductStatus::Inactive]);
    $activeProduct = ms06CreationProduct($seller);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->from(route('orders.create', $inactiveProduct))
        ->post(route('orders.store'), ms06OrderPayload($inactiveProduct))
        ->assertSessionHasErrors('product_id');

    SellerProfile::query()->where('user_id', $seller->id)->update(['status' => 'suspended']);

    $this->actingAs($buyer)
        ->from(route('orders.create', $activeProduct))
        ->post(route('orders.store'), ms06OrderPayload($activeProduct))
        ->assertSessionHasErrors('product_id');

    expect(Order::query()->count())->toBe(0)
        ->and($activeProduct->refresh()->stock)->toBe(10);
});

test('order creation requires an authenticated active account', function () {
    $seller = ms06CreationSeller();
    $product = ms06CreationProduct($seller);

    $this->post(route('orders.store'), ms06OrderPayload($product))
        ->assertRedirect(route('login'));

    $suspended = User::factory()->create(['status' => 'suspended']);

    $this->actingAs($suspended)
        ->post(route('orders.store'), ms06OrderPayload($product))
        ->assertRedirect(route('login'));

    expect(Order::query()->count())->toBe(0)
        ->and($product->refresh()->stock)->toBe(10);
});

test('idempotency key returns the same order per buyer without duplicate side effects', function () {
    $seller = ms06CreationSeller();
    $product = ms06CreationProduct($seller);
    $buyer = User::factory()->create();
    $otherBuyer = User::factory()->create();
    $key = (string) Str::uuid7();

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms06OrderPayload($product, [
            'quantity' => '2',
            'idempotency_key' => $key,
        ]))
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms06OrderPayload($product, [
            'quantity' => '5',
            'idempotency_key' => $key,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('orders.show', $order));

    expect(Order::query()->count())->toBe(1)
        ->and($order->items()->count())->toBe(1)
        ->and($order->statusHistories()->count())->toBe(1)
        ->and($product->refresh()->stock)->toBe(8);

    $this->actingAs($otherBuyer)
        ->post(route('orders.store'), ms06OrderPayload($product, [
            'quantity' => '1',
            'idempotency_key' => $key,
        ]))
        ->assertSessionHasNoErrors();

    expect(Order::query()->count())->toBe(2)
        ->and($product->refresh()->stock)->toBe(7);
});

test('orders from another buyer are independent even when product and idempotency key match', function () {
    $seller = ms06CreationSeller();
    $product = ms06CreationProduct($seller);
    $buyerA = User::factory()->create();
    $buyerB = User::factory()->create();
    $key = (string) Str::uuid7();

    $this->actingAs($buyerA)
        ->post(route('orders.store'), ms06OrderPayload($product, ['idempotency_key' => $key]))
        ->assertSessionHasNoErrors();

    $this->actingAs($buyerB)
        ->post(route('orders.store'), ms06OrderPayload($product, ['idempotency_key' => $key]))
        ->assertSessionHasNoErrors();

    $orders = Order::query()->orderBy('created_at')->get();

    expect($orders)->toHaveCount(2)
        ->and($orders[0]->buyer_id)->not->toBe($orders[1]->buyer_id)
        ->and($orders[0]->order_number)->not->toBe($orders[1]->order_number)
        ->and($product->refresh()->stock)->toBe(6);
});

test('stock cannot be oversold and failed orders do not deduct stock', function () {
    $seller = ms06CreationSeller();
    $product = ms06CreationProduct($seller, ['stock' => 5]);
    $buyer = User::factory()->create();

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms06OrderPayload($product, ['quantity' => '3']))
        ->assertSessionHasNoErrors();

    $this->actingAs($buyer)
        ->post(route('orders.store'), ms06OrderPayload($product, ['quantity' => '2']))
        ->assertSessionHasNoErrors();

    expect($product->refresh()->stock)->toBe(0)
        ->and(Order::query()->count())->toBe(2);

    $this->actingAs($buyer)
        ->from(route('orders.create', $product))
        ->post(route('orders.store'), ms06OrderPayload($product, ['quantity' => '1']))
        ->assertSessionHasErrors('quantity');

    expect(Order::query()->count())->toBe(2)
        ->and($product->refresh()->stock)->toBe(0)
        ->and(DB::table('order_items')->count())->toBe(2);
});
