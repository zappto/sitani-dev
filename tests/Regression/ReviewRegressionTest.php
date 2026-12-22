<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * @return array{0: User, 1: SellerProfile, 2: Product}
 */
function ms11RegFixture(): array
{
    $seller = User::factory()->create();
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Regresi Ulasan',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'status' => SellerStatus::Active,
    ]);
    $product = Product::factory()->create([
        'seller_id' => $seller->id,
        'name' => 'Bayam Regresi Ulasan',
        'description' => 'Sayuran segar',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 5,
        'location' => 'Semarang',
        'status' => ProductStatus::Active,
    ]);

    return [$seller, $profile, $product];
}

function ms11RegCompleteOrder(TestCase $test, User $buyer, User $seller, Product $product): Order
{
    $test->actingAs($buyer)
        ->post(route('orders.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'notes' => null,
            'idempotency_key' => (string) Str::uuid7(),
        ])
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    foreach ([OrderStatus::Accepted, OrderStatus::Processing, OrderStatus::Completed] as $status) {
        $test->actingAs($seller)
            ->patch(route('seller.orders.update-status', $order), ['status' => $status->value])
            ->assertSessionHasNoErrors();
    }

    return $order;
}

test('completed order review affects product and seller ratings without leaking buyer identity', function () {
    [$seller, $profile, $product] = ms11RegFixture();
    $buyer = User::factory()->create([
        'name' => 'Nama Pembeli Regresi',
        'email' => 'buyer-regresi-ms11@example.com',
        'phone' => '081277776666',
    ]);
    $order = ms11RegCompleteOrder($this, $buyer, $seller, $product);

    expect($product->refresh()->stock)->toBe(3)
        ->and($order->refresh()->status)->toBe(OrderStatus::Completed);

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.can_review', true)
            ->where('order.review', null),
        );

    $this->actingAs($buyer)
        ->post(route('orders.reviews.store', $order), [
            'rating' => 4,
            'body' => '  Produk segar dan sesuai pesanan  ',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('orders.show', $order));

    $review = Review::query()->sole();

    expect($review->status)->toBe(ReviewStatus::Visible)
        ->and($review->rating)->toBe(4)
        ->and($review->body)->toBe('Produk segar dan sesuai pesanan');

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.can_review', false)
            ->where('order.review.rating', 4)
            ->where('order.review.body', 'Produk segar dan sesuai pesanan'),
        );

    $this->actingAs($seller)
        ->get(route('seller.orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.status', 'completed')
            ->where('order.items.0.product_name', 'Bayam Regresi Ulasan')
            ->missing('order.review')
            ->missing('order.can_review'),
        );

    $catalog = $this->get(route('products.index', ['q' => 'Regresi Ulasan']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $product->id)
            ->where('products.data.0.rating_average', 4)
            ->where('products.data.0.rating_count', 1),
        );

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.rating_average', 4)
            ->where('product.rating_count', 1)
            ->where('product.seller.rating_average', 4)
            ->where('product.seller.rating_count', 1)
            ->has('product.reviews', 1)
            ->where('product.reviews.0.body', 'Produk segar dan sesuai pesanan')
            ->missing('product.reviews.0.buyer'),
        );

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('seller.rating_average', 4)
            ->where('seller.rating_count', 1)
            ->where('products.data.0.rating_average', 4)
            ->where('products.data.0.rating_count', 1),
        );

    foreach ([
        $this->get(route('products.show', $product))->getContent(),
        $catalog->getContent(),
        $this->get(route('sellers.show', $profile))->getContent(),
    ] as $html) {
        expect($html)->not->toContain('Nama Pembeli Regresi')
            ->and($html)->not->toContain('buyer-regresi-ms11@example.com')
            ->and($html)->not->toContain('081277776666');
    }
});

test('admin takedown hides review and recalculates aggregates while keeping order history intact', function () {
    [$seller, $profile, $product] = ms11RegFixture();
    $buyer = User::factory()->create();
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);
    $order = ms11RegCompleteOrder($this, $buyer, $seller, $product);

    $this->actingAs($buyer)
        ->post(route('orders.reviews.store', $order), [
            'rating' => 5,
            'body' => 'Ulasan akan dimoderasi',
        ])
        ->assertSessionHasNoErrors();

    $review = Review::query()->sole();

    $this->actingAs($admin)
        ->patch(route('admin.reviews.takedown', $review), [])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.reviews.index'));

    expect($review->refresh()->status)->toBe(ReviewStatus::Hidden)
        ->and($product->refresh()->stock)->toBe(3)
        ->and($order->refresh()->status)->toBe(OrderStatus::Completed);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.rating_average', null)
            ->where('product.rating_count', 0)
            ->where('product.seller.rating_average', null)
            ->where('product.seller.rating_count', 0)
            ->has('product.reviews', 0),
        );

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.status', 'completed')
            ->where('order.review.status', 'hidden')
            ->where('order.review.status_label', 'Disembunyikan')
            ->where('order.review.body', 'Ulasan akan dimoderasi'),
        );

    $this->actingAs($admin)
        ->get(route('admin.reviews.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('reviews.data', 1)
            ->where('reviews.data.0.status', 'hidden')
            ->where('reviews.data.0.body', 'Ulasan akan dimoderasi'),
        );
});

test('review access boundaries and existing catalog deactivation remain enforced', function () {
    [$seller, $profile, $product] = ms11RegFixture();
    $buyer = User::factory()->create();
    $otherBuyer = User::factory()->create();
    $order = ms11RegCompleteOrder($this, $buyer, $seller, $product);

    $this->post(route('logout'))->assertRedirect(route('login'));

    $this->get(route('orders.reviews.create', $order))->assertRedirect(route('login'));

    $this->actingAs($otherBuyer)
        ->get(route('orders.reviews.create', $order))
        ->assertForbidden();

    $this->actingAs($seller)
        ->post(route('orders.reviews.store', $order), ['rating' => 5])
        ->assertForbidden();

    $this->actingAs($buyer)
        ->post(route('orders.reviews.store', $order), ['rating' => 9])
        ->assertSessionHasErrors('rating');

    $this->actingAs($buyer)
        ->post(route('orders.reviews.store', $order), ['rating' => 3])
        ->assertSessionHasNoErrors();

    expect(Review::query()->count())->toBe(1);

    $this->actingAs($seller)
        ->delete(route('seller.products.destroy', $product))
        ->assertRedirect(route('seller.products.index'));

    $this->get(route('products.show', $product))->assertNotFound();
    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));

    $this->actingAs($buyer)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.status', 'completed')
            ->where('order.review.rating', 3),
        );

    $this->actingAs($seller)
        ->get(route('seller.products.index'))
        ->assertOk();
});

test('catalog query count stays bounded when multiple products have reviews', function () {
    [$seller] = ms11RegFixture();
    $buyer = User::factory()->create();

    $products = Product::factory()->count(5)->create([
        'seller_id' => $seller->id,
        'status' => ProductStatus::Active,
    ]);

    foreach ($products as $index => $product) {
        $order = Order::factory()->create([
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'total_amount' => 5000,
            'status' => OrderStatus::Completed,
            'idempotency_key' => (string) Str::uuid7(),
        ]);
        Review::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'rating' => $index + 1,
            'status' => ReviewStatus::Visible,
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 6));

    $queryCount = count(DB::getQueryLog());

    expect($queryCount)->toBeLessThan(15);
});
