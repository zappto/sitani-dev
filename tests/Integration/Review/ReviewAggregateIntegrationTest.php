<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Enums\SellerStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function ms11AggSeller(): array
{
    $seller = User::factory()->create();
    $profile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Agregat MS11',
        'status' => SellerStatus::Active,
    ]);

    return [$seller, $profile];
}

function ms11AggProduct(User $seller, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $seller->id,
        'name' => 'Produk Agregat MS11',
        'description' => 'Produk untuk agregat',
        'price' => 4000,
        'unit' => 'kg',
        'stock' => 20,
        'location' => 'Semarang',
        'status' => ProductStatus::Active,
    ], $overrides));
}

function ms11AggReview(
    Product $product,
    int $rating,
    string $body,
    ReviewStatus $status = ReviewStatus::Visible,
    ?CarbonInterface $createdAt = null,
    ?User $buyer = null,
): Review {
    $buyer ??= User::factory()->create([
        'name' => 'Pembeli Rahasia '.Str::random(8),
        'email' => Str::random(10).'@example.com',
        'phone' => '0812'.Str::random(8),
    ]);
    $order = Order::factory()->create([
        'buyer_id' => $buyer->id,
        'seller_id' => $product->seller_id,
        'total_amount' => $product->price,
        'status' => OrderStatus::Completed,
        'idempotency_key' => (string) Str::uuid7(),
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => $product->name,
        'quantity' => 1,
        'unit' => $product->unit,
        'price' => $product->price,
        'subtotal' => $product->price,
    ]);

    $review = Review::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'rating' => $rating,
        'body' => $body,
        'status' => $status,
    ]);

    if ($createdAt instanceof CarbonInterface) {
        $review->created_at = $createdAt;
        $review->updated_at = $createdAt;
        $review->save();
    }

    return $review;
}

test('product and seller without reviews expose null average and zero count', function () {
    [$seller, $profile] = ms11AggSeller();
    $product = ms11AggProduct($seller);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/index', false)
            ->has('products.data', 1)
            ->where('products.data.0.rating_average', null)
            ->where('products.data.0.rating_count', 0),
        );

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/show', false)
            ->where('product.rating_average', null)
            ->where('product.rating_count', 0)
            ->has('product.reviews', 0)
            ->where('product.seller.rating_average', null)
            ->where('product.seller.rating_count', 0),
        );

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sellers/show', false)
            ->where('seller.rating_average', null)
            ->where('seller.rating_count', 0)
            ->where('products.data.0.rating_average', null)
            ->where('products.data.0.rating_count', 0),
        );
});

test('visible reviews produce database aggregates on catalog, detail, and seller profile', function () {
    [$seller, $profile] = ms11AggSeller();
    $product = ms11AggProduct($seller);

    ms11AggReview($product, 4, 'Bagus dan segar');
    ms11AggReview($product, 5, 'Sangat memuaskan');

    $this->get(route('products.index', ['q' => 'Agregat MS11']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.rating_average', 4.5)
            ->where('products.data.0.rating_count', 2),
        );

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.rating_average', 4.5)
            ->where('product.rating_count', 2)
            ->where('product.seller.rating_average', 4.5)
            ->where('product.seller.rating_count', 2)
            ->has('product.reviews', 2),
        );

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('seller.rating_average', 4.5)
            ->where('seller.rating_count', 2)
            ->where('products.data.0.rating_average', 4.5)
            ->where('products.data.0.rating_count', 2),
        );
});

test('hidden reviews are excluded from aggregates and public lists', function () {
    [$seller, $profile] = ms11AggSeller();
    $product = ms11AggProduct($seller);

    ms11AggReview($product, 5, 'Ulasan tampil');
    ms11AggReview($product, 1, 'Ulasan rahasia tersembunyi', ReviewStatus::Hidden);

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.rating_average', 5)
            ->where('product.rating_count', 1)
            ->where('product.seller.rating_average', 5)
            ->where('product.seller.rating_count', 1)
            ->has('product.reviews', 1)
            ->where('product.reviews.0.body', 'Ulasan tampil'),
        );

    $html = $this->get(route('products.show', $product))->getContent();

    expect($html)->not->toContain('Ulasan rahasia tersembunyi');

    $this->get(route('products.index', ['q' => 'Agregat MS11']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('products.data.0.rating_average', 5)
            ->where('products.data.0.rating_count', 1),
        );

    $this->get(route('sellers.show', $profile))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('seller.rating_average', 5)
            ->where('seller.rating_count', 1),
        );
});

test('product detail lists at most five latest visible reviews without buyer pii', function () {
    [$seller] = ms11AggSeller();
    $product = ms11AggProduct($seller);

    for ($index = 1; $index <= 6; $index++) {
        ms11AggReview(
            $product,
            $index,
            'Ulasan ke-'.$index,
            ReviewStatus::Visible,
            now()->subMinutes(10 - $index),
        );
    }

    $response = $this->get(route('products.show', $product));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.rating_count', 6)
            ->where('product.rating_average', 3.5)
            ->has('product.reviews', 5)
            ->where('product.reviews.0.body', 'Ulasan ke-6')
            ->where('product.reviews.4.body', 'Ulasan ke-2')
            ->missing('product.reviews.0.buyer')
            ->missing('product.reviews.0.buyer_id')
            ->missing('product.reviews.0.order_id')
            ->missing('product.reviews.0.email'),
        );

    $html = $response->getContent();

    expect($html)->not->toContain('Ulasan ke-1')
        ->and($html)->not->toContain('Pembeli Rahasia');

    foreach (User::query()->where('id', '!=', $seller->id)->get() as $buyer) {
        expect($html)->not->toContain($buyer->email)
            ->and($html)->not->toContain($buyer->name);
    }
});

test('inactive product and suspended seller remain hidden from public rating pages', function () {
    [$seller, $profile] = ms11AggSeller();
    $product = ms11AggProduct($seller);
    ms11AggReview($product, 5, 'Tetap tersimpan');

    $product->status = ProductStatus::Inactive;
    $product->save();

    $this->get(route('products.show', $product))->assertNotFound();
    $this->get(route('products.index', ['q' => 'Agregat MS11']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('products.data', 0));

    $profile->status = SellerStatus::Suspended;
    $profile->save();

    $this->get(route('sellers.show', $profile))->assertNotFound();
});
