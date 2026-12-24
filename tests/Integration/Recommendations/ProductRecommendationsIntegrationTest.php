<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Enums\SellerStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(CarbonImmutable::create(2026, 12, 23, 12, 0, 0, 'UTC'));
});

function ms13RecSeller(string $sellerName = 'Tani Rekomendasi'): User
{
    $seller = User::factory()->create();
    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => $sellerName,
        'status' => SellerStatus::Active,
    ]);

    return $seller;
}

function ms13RecCategory(string $name): Category
{
    return Category::factory()->create(['name' => $name]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms13RecProduct(User $seller, ?Category $category, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $seller->id,
        'category_id' => $category?->id,
        'status' => ProductStatus::Active,
        'stock' => 5,
        'price' => 5000,
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ], $overrides));
}

function ms13RecSale(Product $product, int $quantity, OrderStatus $status = OrderStatus::Completed): Order
{
    $order = Order::factory()->create([
        'seller_id' => $product->seller_id,
        'status' => $status,
        'total_amount' => $product->price * $quantity,
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => $quantity,
        'price' => $product->price,
        'subtotal' => $product->price * $quantity,
    ]);

    return $order;
}

function ms13RecRating(Product $product, int $rating, ReviewStatus $status = ReviewStatus::Visible, ?User $buyer = null): Review
{
    $order = Order::factory()->create([
        'buyer_id' => $buyer?->id ?? User::factory()->create()->id,
        'status' => OrderStatus::Completed,
    ]);

    return Review::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'rating' => $rating,
        'status' => $status,
    ]);
}

test('product detail recommends at most four eligible products and excludes ineligible ones', function () {
    $seller = ms13RecSeller();
    $suspendedUser = User::factory()->create();
    SellerProfile::factory()->suspended()->create(['user_id' => $suspendedUser->id]);
    $category = ms13RecCategory('Sayuran Rekomendasi');
    $current = ms13RecProduct($seller, $category, ['name' => 'Bayam Saat Ini']);

    $eligible = collect(range(1, 5))->map(fn (int $index) => ms13RecProduct($seller, $category, [
        'name' => "Sayur Eligible {$index}",
        'created_at' => ms13RecDay($index),
    ]));
    $inactive = ms13RecProduct($seller, $category, ['name' => 'Sayur Nonaktif', 'status' => ProductStatus::Inactive]);
    $empty = ms13RecProduct($seller, $category, ['name' => 'Sayur Stok Habis', 'stock' => 0]);
    $suspended = ms13RecProduct($suspendedUser, $category, ['name' => 'Sayur Seller Suspended']);

    $response = $this->get(route('products.show', $current))->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('products/show')
        ->has('recommendations', 4)
        ->where('product.id', $current->id),
    );

    $ids = array_column($response->inertiaProps('recommendations'), 'id');

    expect($ids)->not->toContain($current->id)
        ->and($ids)->not->toContain($inactive->id)
        ->and($ids)->not->toContain($empty->id)
        ->and($ids)->not->toContain($suspended->id)
        ->and(array_diff($ids, $eligible->pluck('id')->all()))->toBe([])
        ->and(array_keys($response->inertiaProps('recommendations.0')))->toEqualCanonicalizing([
            'id',
            'name',
            'price',
            'unit',
            'stock',
            'is_orderable',
            'image_url',
            'location',
            'category',
            'seller_name',
            'distance_km',
            'rating_average',
            'rating_count',
        ]);
});

test('ranks same category first then completed sales then visible rating', function () {
    $seller = ms13RecSeller();
    $categoryA = ms13RecCategory('Sayuran Ranking');
    $categoryB = ms13RecCategory('Buah Ranking');
    $current = ms13RecProduct($seller, $categoryA, ['name' => 'Produk Saat Ini']);

    $highSold = ms13RecProduct($seller, $categoryA, ['name' => 'Terjual Tinggi', 'created_at' => ms13RecDay(1)]);
    ms13RecSale($highSold, 4);
    ms13RecRating($highSold, 2);
    ms13RecRating($highSold, 4);

    $ratedSold = ms13RecProduct($seller, $categoryA, ['name' => 'Rating Lima', 'created_at' => ms13RecDay(2)]);
    ms13RecSale($ratedSold, 2);
    ms13RecRating($ratedSold, 5);

    $newRated = ms13RecProduct($seller, $categoryA, ['name' => 'Baru Rating Lima', 'created_at' => ms13RecDay(3)]);
    ms13RecRating($newRated, 5);

    $noSignal = ms13RecProduct($seller, $categoryA, ['name' => 'Tanpa Sinyal', 'created_at' => ms13RecDay(4)]);
    ms13RecSale($noSignal, 50, OrderStatus::Cancelled);
    ms13RecRating($noSignal, 5, ReviewStatus::Hidden);

    $otherHighSales = ms13RecProduct($seller, $categoryB, ['name' => 'Kategori Lain Laris', 'created_at' => ms13RecDay(5)]);
    ms13RecSale($otherHighSales, 100);

    $response = $this->get(route('products.show', $current))->assertOk();
    $ids = array_column($response->inertiaProps('recommendations'), 'id');

    expect($ids)->toBe([$highSold->id, $ratedSold->id, $newRated->id, $noSignal->id])
        ->and($response->inertiaProps('recommendations.0.rating_average'))->toEqualWithDelta(3.0, 0.01)
        ->and($response->inertiaProps('recommendations.0.rating_count'))->toBe(2)
        ->and($response->inertiaProps('recommendations.2.rating_average'))->toEqualWithDelta(5.0, 0.01)
        ->and($response->inertiaProps('recommendations.3.rating_average'))->toBeNull();
});

test('falls back to other eligible products and returns empty when nothing else is available', function () {
    $seller = ms13RecSeller();
    $category = ms13RecCategory('Kategori Sepi');
    $otherCategory = ms13RecCategory('Kategori Lain');
    $current = ms13RecProduct($seller, $category, ['name' => 'Satu Satunya Kategori']);

    $fallbackHigh = ms13RecProduct($seller, $otherCategory, ['name' => 'Fallback Laris', 'created_at' => ms13RecDay(1)]);
    ms13RecSale($fallbackHigh, 10);
    $fallbackLow = ms13RecProduct($seller, $otherCategory, ['name' => 'Fallback Biasa', 'created_at' => ms13RecDay(2)]);
    $noCategory = ms13RecProduct($seller, null, ['name' => 'Fallback Tanpa Kategori', 'created_at' => ms13RecDay(3)]);

    $response = $this->get(route('products.show', $current))->assertOk();
    $ids = array_column($response->inertiaProps('recommendations'), 'id');

    expect($ids)->toBe([$fallbackHigh->id, $fallbackLow->id, $noCategory->id])
        ->and($ids)->not->toContain($current->id);

    $lonely = ms13RecProduct($seller, $category, ['name' => 'Produk Sendirian']);
    Product::query()
        ->whereIn('id', [$current->id, $fallbackHigh->id, $fallbackLow->id, $noCategory->id, $lonely->id])
        ->update(['status' => ProductStatus::Inactive->value]);
    $alone = ms13RecProduct($seller, $category, ['name' => 'Produk Satu Satunya Aktif']);

    $this->get(route('products.show', $alone))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('recommendations', 0));
});

test('recommendations are deterministic and identical for guest and signed-in viewers', function () {
    $seller = ms13RecSeller();
    $category = ms13RecCategory('Deterministik');
    $current = ms13RecProduct($seller, $category, ['name' => 'Produk Deterministik']);
    $products = collect(range(1, 5))->map(fn (int $index) => ms13RecProduct($seller, $category, [
        'name' => "Kandidat {$index}",
        'created_at' => ms13RecDay(1),
    ]));

    $firstGuest = $this->get(route('products.show', $current))->assertOk();
    $secondGuest = $this->get(route('products.show', $current))->assertOk();
    $buyer = User::factory()->create();
    $buyerResponse = $this->actingAs($buyer)->get(route('products.show', $current))->assertOk();

    $guestIds = array_column($firstGuest->inertiaProps('recommendations'), 'id');
    $secondIds = array_column($secondGuest->inertiaProps('recommendations'), 'id');
    $buyerIds = array_column($buyerResponse->inertiaProps('recommendations'), 'id');

    expect($guestIds)->toBe($secondIds)
        ->and($buyerIds)->toBe($guestIds)
        ->and($guestIds)->toHaveCount(4)
        ->and(array_diff($guestIds, $products->pluck('id')->all()))->toBe([]);
});

test('recommendations stay read-only and never expose buyer personal data', function () {
    $seller = ms13RecSeller();
    $category = ms13RecCategory('Privasi');
    $current = ms13RecProduct($seller, $category, ['name' => 'Produk Privasi']);
    $candidate = ms13RecProduct($seller, $category, ['name' => 'Kandidat Privasi']);
    $buyer = User::factory()->create([
        'name' => 'Pembeli Rahasia MS13',
        'email' => 'pembeli-rahasia-ms13@example.com',
        'phone' => '081377776666',
    ]);
    $order = ms13RecSale($candidate, 3);
    Order::query()->whereKey($order->id)->update(['buyer_id' => $buyer->id]);
    ms13RecRating($candidate, 5, ReviewStatus::Visible, $buyer);

    $before = Product::query()->orderBy('id')->get(['id', 'price', 'stock', 'status'])->toArray();

    $response = $this->get(route('products.show', $current))->assertOk();
    $recommendations = $response->inertiaProps('recommendations');

    expect($recommendations)->toHaveCount(1)
        ->and($recommendations[0]['id'])->toBe($candidate->id)
        ->and(json_encode($recommendations))->not->toContain('Pembeli Rahasia MS13')
        ->and(json_encode($recommendations))->not->toContain('pembeli-rahasia-ms13@example.com')
        ->and(json_encode($recommendations))->not->toContain('081377776666');

    expect(Product::query()->orderBy('id')->get(['id', 'price', 'stock', 'status'])->toArray())->toBe($before)
        ->and($candidate->refresh()->stock)->toBe(5)
        ->and($candidate->price)->toBe(5000)
        ->and($candidate->status)->toBe(ProductStatus::Active);
});

test('recommendations stay within a bounded query count on a larger catalog', function () {
    $seller = ms13RecSeller();
    $category = ms13RecCategory('Katalog Besar');
    $current = ms13RecProduct($seller, $category, ['name' => 'Produk Katalog Besar']);

    Product::factory()->count(45)->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'name' => 'Kandidat Katalog Besar',
        'status' => ProductStatus::Active,
        'stock' => 10,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $response = $this->get(route('products.show', $current))->assertOk();
        $queryCount = count(DB::getQueryLog());
    } finally {
        DB::disableQueryLog();
    }

    expect($queryCount)->toBeLessThanOrEqual(16)
        ->and($response->inertiaProps('recommendations'))->toHaveCount(4);
});

function ms13RecDay(int $day): CarbonImmutable
{
    return CarbonImmutable::create(2026, 12, 20, 8, 0, 0, 'UTC')->subDays($day);
}
