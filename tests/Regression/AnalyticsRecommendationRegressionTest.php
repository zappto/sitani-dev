<?php

declare(strict_types=1);

use App\Actions\Analytics\BuildDailyMetric;
use App\Actions\Order\CreateOrder;
use App\Data\OrderData;
use App\Enums\CategoryStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ReportStatus;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Report;
use App\Models\SellerProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(CarbonImmutable::create(2026, 12, 23, 12, 0, 0, 'UTC'));
});

function ms13RegSeller(string $name = 'Tani Regresi MS13'): SellerProfile
{
    $seller = User::factory()->create(['status' => UserStatus::Active]);

    return SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => $name,
        'status' => SellerStatus::Active,
        'location' => 'Semarang',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ]);
}

function ms13RegCategory(string $name = 'Sayuran Regresi MS13'): Category
{
    return Category::factory()->create([
        'name' => $name,
        'status' => CategoryStatus::Active,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms13RegProduct(SellerProfile $profile, Category $category, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $profile->user_id,
        'category_id' => $category->id,
        'name' => 'Produk Regresi MS13',
        'description' => 'Deskripsi produk regresi',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 8,
        'status' => ProductStatus::Active,
        'location' => 'Semarang',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
        'created_at' => CarbonImmutable::create(2026, 12, 22, 9, 0, 0, 'UTC'),
    ], $overrides));
}

test('catalog without radius keeps distance ordering and product detail contract', function () {
    $profile = ms13RegSeller();
    $category = ms13RegCategory();

    $near = ms13RegProduct($profile, $category, ['name' => 'Regresi Dekat', 'created_at' => CarbonImmutable::create(2026, 12, 22, 8, 0, 0, 'UTC')]);
    $far = ms13RegProduct($profile, $category, [
        'name' => 'Regresi Jauh',
        'location' => 'Jakarta',
        'latitude' => '-6.2088',
        'longitude' => '106.8456',
        'created_at' => CarbonImmutable::create(2026, 12, 22, 9, 0, 0, 'UTC'),
    ]);
    $withoutCoordinates = ms13RegProduct($profile, $category, [
        'name' => 'Regresi Tanpa Koordinat',
        'latitude' => null,
        'longitude' => null,
        'created_at' => CarbonImmutable::create(2026, 12, 22, 10, 0, 0, 'UTC'),
    ]);
    ms13RegProduct($profile, $category, ['name' => 'Regresi Nonaktif', 'status' => ProductStatus::Inactive]);

    $catalog = $this->get(route('products.index', [
        'q' => 'Regresi',
        'category_id' => $category->id,
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ]))->assertOk();

    $catalog->assertInertia(fn (Assert $page) => $page
        ->component('products/index')
        ->where('filters.radius_km', null)
        ->where('location_fallback', false)
        ->has('products.data', 3)
        ->where('products.data.0.id', $near->id)
        ->where('products.data.1.id', $far->id)
        ->where('products.data.2.id', $withoutCoordinates->id)
        ->where('products.data.2.distance_km', null),
    );

    $detail = $this->get(route('products.show', $near))->assertOk();

    $detail->assertInertia(fn (Assert $page) => $page
        ->component('products/show')
        ->where('product.id', $near->id)
        ->where('product.name', 'Regresi Dekat')
        ->where('product.description', 'Deskripsi produk regresi')
        ->where('product.price', 5000)
        ->where('product.unit', 'ikat')
        ->where('product.stock', 8)
        ->where('product.is_orderable', true)
        ->where('product.seller.seller_name', 'Tani Regresi MS13')
        ->has('product.reviews', 0)
        ->where('product.rating_average', null)
        ->where('product.rating_count', 0)
        ->has('recommendations', 2),
    );

    $recommendationIds = array_column($detail->inertiaProps('recommendations'), 'id');

    expect($recommendationIds)->toContain($far->id)
        ->and($recommendationIds)->toContain($withoutCoordinates->id)
        ->and($recommendationIds)->not->toContain($near->id)
        ->and($near->refresh()->stock)->toBe(8)
        ->and($near->price)->toBe(5000)
        ->and($near->status)->toBe(ProductStatus::Active);
});

test('order creation keeps single stock decrement and analytics snapshot matches admin summary', function () {
    Notification::fake();
    $profile = ms13RegSeller();
    $category = ms13RegCategory();
    $product = ms13RegProduct($profile, $category, ['name' => 'Regresi Pesanan', 'stock' => 10]);
    $buyer = User::factory()->create(['status' => UserStatus::Active]);
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);
    $otherSeller = ms13RegSeller('Tani Lain Regresi');
    $otherProduct = ms13RegProduct($otherSeller, $category, ['name' => 'Produk Stok Kosong', 'stock' => 0]);
    Report::factory()->create([
        'reporter_id' => $buyer->id,
        'product_id' => $product->id,
        'reason' => 'other',
        'status' => ReportStatus::Open,
    ]);

    $order = app(CreateOrder::class)->handle($buyer, new OrderData(
        $product->id,
        3,
        null,
        (string) Str::uuid7(),
    ));

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($product->refresh()->stock)->toBe(7)
        ->and(Order::query()->count())->toBe(1);

    $metric = app(BuildDailyMetric::class)->handle('2026-12-23');

    expect($metric->orders_created)->toBe(1)
        ->and($metric->pending_orders)->toBe(1)
        ->and($metric->active_products)->toBe(2)
        ->and($metric->out_of_stock_products)->toBe(1)
        ->and($metric->open_reports)->toBe(1)
        ->and($metric->active_sellers)->toBe(2);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('summary.active_products', $metric->active_products)
            ->where('summary.active_sellers', $metric->active_sellers)
            ->where('summary.open_reports', $metric->open_reports),
        );

    $this->actingAs($buyer)
        ->get(route('products.show', $otherProduct))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('products/show')
            ->has('recommendations', 1)
            ->where('recommendations.0.id', $product->id)
            ->where('recommendations.0.is_orderable', true),
        );
});

test('radius fallback preserves existing filters and admin navigation still includes existing sections', function () {
    $profile = ms13RegSeller();
    $category = ms13RegCategory();
    $far = ms13RegProduct($profile, $category, [
        'name' => 'Regresi Fallback',
        'price' => 7000,
        'location' => 'Jakarta',
        'latitude' => '-6.2088',
        'longitude' => '106.8456',
    ]);
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);

    $response = $this->get(route('products.index', [
        'q' => 'Regresi Fallback',
        'category_id' => $category->id,
        'min_price' => '5000',
        'max_price' => '10000',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
        'radius_km' => '5',
    ]))->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->where('location_fallback', true)
        ->where('filters.radius_km', 5)
        ->where('filters.category_id', $category->id)
        ->where('filters.min_price', 5000)
        ->where('filters.max_price', 10000)
        ->has('products.data', 1)
        ->where('products.data.0.id', $far->id),
    );

    $this->actingAs($admin)
        ->get(route('admin.analytics.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/analytics/index')
            ->where('period', 30)
            ->has('metrics', 0),
        );
});
