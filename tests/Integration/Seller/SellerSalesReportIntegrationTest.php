<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function ms12Seller(): User
{
    $seller = User::factory()->create();

    SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'seller_name' => 'Tani Laporan MS12',
        'contact' => '081234567890',
        'location' => 'Semarang',
        'status' => SellerStatus::Active,
    ]);

    return $seller;
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms12Order(User $seller, array $overrides = []): Order
{
    $buyer = User::factory()->create();

    return Order::factory()->create(array_merge([
        'buyer_id' => $buyer->id,
        'seller_id' => $seller->id,
        'total_amount' => 10000,
        'status' => OrderStatus::Pending,
        'payment_status' => PaymentStatus::Unpaid,
        'idempotency_key' => (string) Str::uuid7(),
    ], $overrides));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms12Item(Order $order, array $overrides = []): OrderItem
{
    return OrderItem::factory()->create(array_merge([
        'order_id' => $order->id,
        'product_id' => null,
        'product_name' => 'Bayam MS12',
        'quantity' => 2,
        'unit' => 'ikat',
        'price' => 5000,
        'subtotal' => 10000,
    ], $overrides));
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms12Product(User $seller, array $overrides = []): Product
{
    return Product::factory()->create(array_merge([
        'seller_id' => $seller->id,
        'name' => 'Bayam MS12',
        'price' => 5000,
        'unit' => 'ikat',
        'stock' => 20,
        'status' => ProductStatus::Active,
    ], $overrides));
}

/**
 * @return list<string>
 */
function ms12ReportQueries(): array
{
    return collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(static fn (string $sql): bool => preg_match('/from "(orders|order_items)"/', $sql) === 1)
        ->values()
        ->all();
}

test('guests are redirected to login from seller sales report', function () {
    $this->get(route('seller.reports.index'))->assertRedirect(route('login'));
});

test('non sellers and suspended sellers are forbidden from sales report', function () {
    $buyer = User::factory()->create();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $suspendedSeller = ms12Seller();
    SellerProfile::query()
        ->where('user_id', $suspendedSeller->id)
        ->update(['status' => SellerStatus::Suspended]);
    $suspendedAccount = ms12Seller();
    User::query()
        ->whereKey($suspendedAccount->id)
        ->update(['status' => UserStatus::Suspended]);
    $suspendedAccount->refresh();

    $this->actingAs($buyer)
        ->get(route('seller.reports.index'))
        ->assertForbidden();
    $this->actingAs($admin)
        ->get(route('seller.reports.index'))
        ->assertForbidden();
    $this->actingAs($suspendedSeller)
        ->get(route('seller.reports.index'))
        ->assertForbidden();

    $this->actingAs($suspendedAccount)
        ->get(route('seller.reports.index'))
        ->assertRedirect(route('login'));
});

test('active seller sees an empty report with default period and safe props', function () {
    $seller = ms12Seller();

    $this->actingAs($seller)
        ->get(route('seller.reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('seller/reports/index', false)
            ->where('period', '30d')
            ->has('period_options', 3)
            ->where('period_options.0.value', '7d')
            ->where('period_options.2.value', '90d')
            ->has('range.from')
            ->has('range.to')
            ->where('summary.revenue', 0)
            ->where('summary.total_orders', 0)
            ->where('summary.completed_orders', 0)
            ->where('top_products', []),
        );
});

test('sales report rejects invalid period and unknown query fields', function () {
    $seller = ms12Seller();

    foreach ([
        ['period' => 'invalid'],
        ['period' => '365d'],
        ['seller_id' => (string) Str::uuid7()],
        ['page' => '1'],
    ] as $query) {
        $this->actingAs($seller)
            ->from(route('seller.reports.index'))
            ->get(route('seller.reports.index', $query))
            ->assertSessionHasErrors(array_key_first($query));

        $this->actingAs($seller)
            ->getJson(route('seller.reports.index', $query))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(array_key_first($query));
    }
});

test('report summarizes only completed revenue, counts all orders, isolates sellers, and hides buyer pii', function () {
    $seller = ms12Seller();
    $otherSeller = ms12Seller();
    $buyer = User::factory()->create([
        'name' => 'Pembeli Rahasia MS12',
        'email' => 'pembeli-rahasia-ms12@example.com',
        'phone' => '081299998888',
        'address' => 'Jalan Rahasia Nomor 12',
    ]);

    foreach ([
        [OrderStatus::Pending, 2000],
        [OrderStatus::Accepted, 3000],
        [OrderStatus::Processing, 4000],
        [OrderStatus::ReadyForPickup, 5000],
        [OrderStatus::Completed, 15000],
        [OrderStatus::Rejected, 6000],
        [OrderStatus::Cancelled, 7000],
    ] as $index => [$status, $total]) {
        ms12Order($seller, [
            'buyer_id' => $buyer->id,
            'status' => $status,
            'total_amount' => $total,
            'order_number' => 'STN-MS12-'.$index,
            'created_at' => now()->subMinutes(30 - $index),
        ]);
    }

    ms12Order($otherSeller, [
        'buyer_id' => $buyer->id,
        'status' => OrderStatus::Completed,
        'total_amount' => 999999,
        'order_number' => 'STN-MS12-OTHER',
        'created_at' => now()->subMinute(),
    ]);

    $response = $this->actingAs($seller)
        ->get(route('seller.reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.revenue', 15000)
            ->where('summary.total_orders', 7)
            ->where('summary.completed_orders', 1)
            ->missing('summary.buyers')
            ->missing('orders'),
        );

    $content = $response->getContent();

    expect($content)->not->toContain('Pembeli Rahasia MS12')
        ->and($content)->not->toContain('pembeli-rahasia-ms12@example.com')
        ->and($content)->not->toContain('081299998888')
        ->and($content)->not->toContain('Jalan Rahasia Nomor 12');
});

test('report ranks top completed products with tie breakers, snapshot data, and a hard limit of five', function () {
    $seller = ms12Seller();
    $otherSeller = ms12Seller();
    $buyer = User::factory()->create();

    $bayam = ms12Product($seller, ['name' => 'Bayam MS12']);
    $cabai = ms12Product($seller, ['name' => 'Cabai MS12']);
    $tomat = ms12Product($seller, ['name' => 'Tomat MS12', 'status' => ProductStatus::Inactive]);
    $kentang = ms12Product($seller, ['name' => 'Kentang MS12']);
    $wortel = ms12Product($seller, ['name' => 'Wortel MS12']);
    $sawi = ms12Product($seller, ['name' => 'Sawi MS12']);

    $bigOrder = ms12Order($seller, [
        'buyer_id' => $buyer->id,
        'status' => OrderStatus::Completed,
        'total_amount' => 162000,
        'order_number' => 'STN-MS12-TOP-1',
        'created_at' => now()->subHours(2),
    ]);

    ms12Item($bigOrder, ['product_id' => $bayam->id, 'product_name' => 'Bayam MS12', 'unit' => 'ikat', 'quantity' => 6, 'subtotal' => 30000]);
    ms12Item($bigOrder, ['product_id' => $cabai->id, 'product_name' => 'Cabai MS12', 'unit' => 'kg', 'quantity' => 8, 'subtotal' => 40000]);
    ms12Item($bigOrder, ['product_id' => $tomat->id, 'product_name' => 'Tomat MS12', 'unit' => 'kg', 'quantity' => 8, 'subtotal' => 32000]);
    ms12Item($bigOrder, ['product_id' => $sawi->id, 'product_name' => 'Sawi MS12', 'unit' => 'ikat', 'quantity' => 1, 'subtotal' => 10000]);
    ms12Item($bigOrder, ['product_id' => $wortel->id, 'product_name' => 'Wortel MS12', 'unit' => 'kg', 'quantity' => 5, 'subtotal' => 25000]);
    ms12Item($bigOrder, ['product_id' => $kentang->id, 'product_name' => 'Kentang MS12', 'unit' => 'kg', 'quantity' => 5, 'subtotal' => 25000]);

    $secondOrder = ms12Order($seller, [
        'buyer_id' => $buyer->id,
        'status' => OrderStatus::Completed,
        'total_amount' => 20000,
        'order_number' => 'STN-MS12-TOP-2',
        'created_at' => now()->subHour(),
    ]);
    ms12Item($secondOrder, ['product_id' => $bayam->id, 'product_name' => 'Bayam MS12', 'unit' => 'ikat', 'quantity' => 4, 'subtotal' => 20000]);

    $deletedOrder = ms12Order($seller, [
        'buyer_id' => $buyer->id,
        'status' => OrderStatus::Completed,
        'total_amount' => 30000,
        'order_number' => 'STN-MS12-TOP-3',
        'created_at' => now()->subMinutes(30),
    ]);
    ms12Item($deletedOrder, ['product_id' => null, 'product_name' => 'Produk Terhapus', 'unit' => 'karung', 'quantity' => 6, 'subtotal' => 30000]);

    $pendingOrder = ms12Order($seller, [
        'buyer_id' => $buyer->id,
        'status' => OrderStatus::Pending,
        'total_amount' => 500000,
        'order_number' => 'STN-MS12-TOP-4',
        'created_at' => now()->subMinutes(20),
    ]);
    ms12Item($pendingOrder, ['product_id' => null, 'product_name' => 'Tidak Laku MS12', 'quantity' => 100, 'subtotal' => 500000]);

    $otherOrder = ms12Order($otherSeller, [
        'buyer_id' => $buyer->id,
        'status' => OrderStatus::Completed,
        'total_amount' => 500000,
        'order_number' => 'STN-MS12-TOP-5',
        'created_at' => now()->subMinutes(10),
    ]);
    ms12Item($otherOrder, ['product_id' => null, 'product_name' => 'Seller Lain MS12', 'quantity' => 100, 'subtotal' => 500000]);

    $this->actingAs($seller)
        ->get(route('seller.reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('top_products', 5)
            ->where('top_products.0.product_id', $bayam->id)
            ->where('top_products.0.product_name', 'Bayam MS12')
            ->where('top_products.0.unit', 'ikat')
            ->where('top_products.0.quantity_sold', 10)
            ->where('top_products.0.revenue', 50000)
            ->where('top_products.1.product_id', $cabai->id)
            ->where('top_products.1.quantity_sold', 8)
            ->where('top_products.1.revenue', 40000)
            ->where('top_products.2.product_id', $tomat->id)
            ->where('top_products.2.quantity_sold', 8)
            ->where('top_products.2.revenue', 32000)
            ->where('top_products.3.product_id', null)
            ->where('top_products.3.product_name', 'Produk Terhapus')
            ->where('top_products.3.unit', 'karung')
            ->where('top_products.3.quantity_sold', 6)
            ->where('top_products.3.revenue', 30000)
            ->where('top_products.4.product_id', $kentang->id)
            ->where('top_products.4.product_name', 'Kentang MS12')
            ->where('top_products.4.quantity_sold', 5)
            ->where('top_products.4.revenue', 25000),
        );
});

test('report filters orders by each period boundary inclusively', function () {
    $seller = ms12Seller();
    $this->travelTo(CarbonImmutable::parse('2026-03-15 12:00:00'));

    $cases = [
        ['STN-MS12-PERIOD-1', '2026-03-15 23:59:59', 1000],
        ['STN-MS12-PERIOD-2', '2026-03-09 00:00:00', 2000],
        ['STN-MS12-PERIOD-3', '2026-03-08 23:59:59', 4000],
        ['STN-MS12-PERIOD-4', '2026-02-14 00:00:00', 8000],
        ['STN-MS12-PERIOD-5', '2026-02-13 23:59:59', 16000],
        ['STN-MS12-PERIOD-6', '2025-12-16 00:00:00', 32000],
        ['STN-MS12-PERIOD-7', '2025-12-15 23:59:59', 64000],
        ['STN-MS12-PERIOD-8', '2026-03-16 00:00:00', 128000],
    ];

    foreach ($cases as [$number, $createdAt, $total]) {
        ms12Order($seller, [
            'status' => OrderStatus::Completed,
            'total_amount' => $total,
            'order_number' => $number,
            'created_at' => CarbonImmutable::parse($createdAt),
        ]);
    }

    $expectations = [
        '7d' => ['from' => '2026-03-09', 'to' => '2026-03-15', 'revenue' => 3000, 'orders' => 2],
        '30d' => ['from' => '2026-02-14', 'to' => '2026-03-15', 'revenue' => 15000, 'orders' => 4],
        '90d' => ['from' => '2025-12-16', 'to' => '2026-03-15', 'revenue' => 63000, 'orders' => 6],
    ];

    foreach ($expectations as $period => $expected) {
        $this->actingAs($seller)
            ->get(route('seller.reports.index', ['period' => $period]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('period', $period)
                ->where('range.from', $expected['from'])
                ->where('range.to', $expected['to'])
                ->where('summary.revenue', $expected['revenue'])
                ->where('summary.total_orders', $expected['orders'])
                ->where('summary.completed_orders', $expected['orders']),
            );
    }
});

test('report uses two bounded aggregate queries regardless of order volume and has supporting index', function () {
    $seller = ms12Seller();
    $product = ms12Product($seller);

    foreach (range(1, 2) as $index) {
        $order = ms12Order($seller, [
            'status' => OrderStatus::Completed,
            'total_amount' => 10000,
            'order_number' => 'STN-MS12-PERF-'.$index,
            'created_at' => now()->subMinutes($index),
        ]);
        ms12Item($order, [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'subtotal' => 10000,
        ]);
    }

    $this->actingAs($seller);
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('seller.reports.index'))->assertOk();
    $firstQueries = ms12ReportQueries();
    DB::disableQueryLog();

    foreach (range(3, 32) as $index) {
        $order = ms12Order($seller, [
            'status' => OrderStatus::Completed,
            'total_amount' => 10000,
            'order_number' => 'STN-MS12-PERF-'.$index,
            'created_at' => now()->subMinutes($index),
        ]);
        ms12Item($order, [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'subtotal' => 10000,
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('seller.reports.index'))->assertOk();
    $secondQueries = ms12ReportQueries();
    DB::disableQueryLog();

    $normalizedFirst = array_map(static fn (string $sql): string => preg_replace('/\s+/', ' ', $sql), $firstQueries);
    $normalizedSecond = array_map(static fn (string $sql): string => preg_replace('/\s+/', ' ', $sql), $secondQueries);

    expect($firstQueries)->toHaveCount(2)
        ->and($secondQueries)->toHaveCount(2)
        ->and($normalizedFirst)->toBe($normalizedSecond)
        ->and(collect($secondQueries)->contains(static fn (string $sql): bool => str_contains(strtolower($sql), 'sum(') && str_contains(strtolower($sql), 'completed')))->toBeTrue()
        ->and(collect($secondQueries)->contains(static fn (string $sql): bool => str_contains(strtolower($sql), 'group by') && str_contains(strtolower($sql), 'limit 5')))->toBeTrue()
        ->and(Schema::hasIndex('orders', ['seller_id', 'status', 'created_at']))->toBeTrue();
});
