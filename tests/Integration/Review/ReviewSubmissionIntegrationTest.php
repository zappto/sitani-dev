<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function ms11Seller(): User
{
    $seller = User::factory()->create([
        'name' => 'Seller Rahasia MS11',
        'email' => 'seller-ms11@example.com',
        'phone' => '081200000111',
    ]);
    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani MS11',
    ]);

    return $seller;
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms11Product(User $seller, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $seller->id,
        'name' => 'Bayam MS11',
        'description' => 'Sayuran segar',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 10,
        'location' => 'Semarang',
        'status' => ProductStatus::Active,
    ], $overrides));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms11Order(
    User $buyer,
    Product $product,
    OrderStatus $status = OrderStatus::Completed,
    array $overrides = [],
): Order {
    $order = Order::factory()->create(array_merge([
        'buyer_id' => $buyer->id,
        'seller_id' => $product->seller_id,
        'total_amount' => $product->price * 2,
        'status' => $status,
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

    return $order;
}

test('guests are redirected to login for review pages', function () {
    $seller = ms11Seller();
    $product = ms11Product($seller);
    $buyer = User::factory()->create();
    $order = ms11Order($buyer, $product);

    $this->get(route('orders.reviews.create', $order))->assertRedirect(route('login'));
    $this->post(route('orders.reviews.store', $order), [
        'rating' => 5,
        'body' => 'Mantap',
    ])->assertRedirect(route('login'));

    expect(Review::query()->count())->toBe(0);
});

test('owner buyer can review a completed order with server-derived target', function () {
    $seller = ms11Seller();
    $product = ms11Product($seller);
    $buyer = User::factory()->create([
        'name' => 'Pembeli Rahasia MS11',
        'email' => 'pembeli-ms11@example.com',
        'phone' => '081299998888',
    ]);
    $order = ms11Order($buyer, $product);

    $this->actingAs($buyer)
        ->get(route('orders.reviews.create', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reviews/create', false)
            ->where('order.id', $order->id)
            ->where('order.order_number', $order->order_number)
            ->where('order.product_name', 'Bayam MS11')
            ->where('order.rating', null)
            ->missing('order.buyer')
            ->missing('order.buyer_email'),
        );

    $this->actingAs($buyer)
        ->post(route('orders.reviews.store', $order), [
            'rating' => 5,
            'body' => '  Sayuran segar dan pengiriman rapi  ',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('orders.show', $order));

    $review = Review::query()->sole();

    expect($review->order_id)->toBe($order->id)
        ->and($review->product_id)->toBe($product->id)
        ->and($review->rating)->toBe(5)
        ->and($review->body)->toBe('Sayuran segar dan pengiriman rapi')
        ->and($review->status->value)->toBe('visible');

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('orders/show', false)
            ->where('order.can_review', false)
            ->where('order.review.rating', 5)
            ->where('order.review.body', 'Sayuran segar dan pengiriman rapi')
            ->where('order.review.status', 'visible')
            ->where('order.review.status_label', 'Tampil'),
        );

    $this->actingAs($seller)
        ->get(route('seller.orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('seller/orders/show', false)
            ->missing('order.can_review')
            ->missing('order.review'),
        );
});

test('completed order without review exposes can_review true to buyer only', function () {
    $seller = ms11Seller();
    $product = ms11Product($seller);
    $buyer = User::factory()->create();
    $order = ms11Order($buyer, $product);

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.can_review', true)
            ->where('order.review', null),
        );

    $this->actingAs($seller)
        ->get(route('seller.orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('order.can_review')
            ->missing('order.review'),
        );
});

test('non owners and sellers are forbidden from reviewing an order', function () {
    $seller = ms11Seller();
    $product = ms11Product($seller);
    $buyer = User::factory()->create();
    $stranger = User::factory()->create();
    $order = ms11Order($buyer, $product);

    foreach ([$stranger, $seller] as $user) {
        $this->actingAs($user)
            ->get(route('orders.reviews.create', $order))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('orders.reviews.store', $order), [
                'rating' => 5,
                'body' => 'Tidak berhak',
            ])
            ->assertForbidden();
    }

    expect(Review::query()->count())->toBe(0);
});

test('buyer cannot review orders that are not completed', function (OrderStatus $status) {
    $seller = ms11Seller();
    $product = ms11Product($seller);
    $buyer = User::factory()->create();
    $order = ms11Order($buyer, $product, $status);

    $this->actingAs($buyer)
        ->get(route('orders.reviews.create', $order))
        ->assertRedirect(route('orders.show', $order));

    $this->actingAs($buyer)
        ->from(route('orders.show', $order))
        ->post(route('orders.reviews.store', $order), [
            'rating' => 5,
            'body' => 'Belum selesai',
        ])
        ->assertSessionHasErrors('order')
        ->assertRedirect(route('orders.show', $order));

    expect(Review::query()->count())->toBe(0);
})->with([
    'pending' => OrderStatus::Pending,
    'accepted' => OrderStatus::Accepted,
    'processing' => OrderStatus::Processing,
    'ready for pickup' => OrderStatus::ReadyForPickup,
    'rejected' => OrderStatus::Rejected,
    'cancelled' => OrderStatus::Cancelled,
]);

test('buyer cannot submit a second review for the same order', function () {
    $seller = ms11Seller();
    $product = ms11Product($seller);
    $buyer = User::factory()->create();
    $order = ms11Order($buyer, $product);

    $this->actingAs($buyer)
        ->post(route('orders.reviews.store', $order), [
            'rating' => 4,
            'body' => 'Ulasan pertama',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($buyer)
        ->from(route('orders.show', $order))
        ->post(route('orders.reviews.store', $order), [
            'rating' => 1,
            'body' => 'Ulasan kedua',
        ])
        ->assertSessionHasErrors('order')
        ->assertRedirect(route('orders.show', $order));

    $review = Review::query()->sole();

    expect(Review::query()->count())->toBe(1)
        ->and($review->rating)->toBe(4)
        ->and($review->body)->toBe('Ulasan pertama');

    $this->actingAs($buyer)
        ->get(route('orders.reviews.create', $order))
        ->assertRedirect(route('orders.show', $order));
});

test('review payload rejects invalid rating, long body, and unknown fields', function (array $payload, string $field) {
    $seller = ms11Seller();
    $product = ms11Product($seller);
    $buyer = User::factory()->create();
    $order = ms11Order($buyer, $product);

    $this->actingAs($buyer)
        ->from(route('orders.show', $order))
        ->post(route('orders.reviews.store', $order), $payload)
        ->assertSessionHasErrors($field)
        ->assertRedirect(route('orders.show', $order));

    expect(Review::query()->count())->toBe(0);
})->with([
    'missing rating' => [['body' => 'Bagus'], 'rating'],
    'zero rating' => [['rating' => 0], 'rating'],
    'six rating' => [['rating' => 6], 'rating'],
    'decimal rating' => [['rating' => 4.5], 'rating'],
    'string rating' => [['rating' => 'lima'], 'rating'],
    'body too long' => [['rating' => 5, 'body' => str_repeat('a', 1001)], 'body'],
    'unknown status' => [['rating' => 5, 'status' => 'hidden'], 'status'],
    'unknown product' => [['rating' => 5, 'product_id' => '00000000-0000-0000-0000-000000000000'], 'product_id'],
    'unknown order' => [['rating' => 5, 'order_id' => '00000000-0000-0000-0000-000000000000'], 'order_id'],
    'unknown buyer' => [['rating' => 5, 'buyer_id' => '00000000-0000-0000-0000-000000000000'], 'buyer_id'],
]);

test('blank review body is stored as null and inactive product can still be reviewed for completed order', function () {
    $seller = ms11Seller();
    $product = ms11Product($seller);
    $buyer = User::factory()->create();
    $order = ms11Order($buyer, $product);

    $product->status = ProductStatus::Inactive;
    $product->save();

    $this->actingAs($buyer)
        ->get(route('orders.reviews.create', $order))
        ->assertOk();

    $this->actingAs($buyer)
        ->post(route('orders.reviews.store', $order), [
            'rating' => 3,
            'body' => '   ',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('orders.show', $order));

    $review = Review::query()->sole();

    expect($review->body)->toBeNull()
        ->and($review->product_id)->toBe($product->id);
});

test('review form is unavailable once the order has been reviewed', function () {
    $seller = ms11Seller();
    $product = ms11Product($seller);
    $buyer = User::factory()->create();
    $order = ms11Order($buyer, $product);

    $this->actingAs($buyer)
        ->post(route('orders.reviews.store', $order), ['rating' => 5])
        ->assertSessionHasNoErrors();

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.can_review', false)
            ->where('order.review.rating', 5),
        );
});
