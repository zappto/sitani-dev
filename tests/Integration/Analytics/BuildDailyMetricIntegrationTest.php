<?php

declare(strict_types=1);

use App\Actions\Analytics\BuildDailyMetric;
use App\Actions\Analytics\PruneDailyMetrics;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\SellerStatus;
use App\Enums\UserStatus;
use App\Models\AnalyticsDailyMetric;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Report;
use App\Models\SellerProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function ms13Day(int $day, int $hour = 12): CarbonImmutable
{
    return CarbonImmutable::create(2026, 12, $day, $hour, 0, 0, 'UTC');
}

test('builds daily event metrics and operational snapshot from domain data', function () {
    $this->travelTo(ms13Day(23, 10));

    $seller = User::factory()->create([
        'created_at' => ms13Day(20, 8),
        'status' => UserStatus::Active,
    ]);
    $activeSellerProfile = SellerProfile::factory()->create([
        'user_id' => $seller->id,
        'status' => SellerStatus::Active,
    ]);
    $anotherSeller = User::factory()->create([
        'created_at' => ms13Day(20, 9),
        'status' => UserStatus::Active,
    ]);
    SellerProfile::factory()->create([
        'user_id' => $anotherSeller->id,
        'status' => SellerStatus::Active,
    ]);
    $suspendedSellerUser = User::factory()->create(['status' => UserStatus::Active]);
    SellerProfile::factory()->suspended()->create(['user_id' => $suspendedSellerUser->id]);
    $suspendedUser = User::factory()->create(['status' => UserStatus::Suspended]);
    SellerProfile::factory()->create(['user_id' => $suspendedUser->id]);
    User::factory()->create(['created_at' => ms13Day(19, 8)]);
    User::factory()->create(['created_at' => ms13Day(21, 8)]);

    $category = Category::factory()->create();

    Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'status' => ProductStatus::Active,
        'stock' => 5,
        'created_at' => ms13Day(20, 8),
    ]);
    Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'status' => ProductStatus::Active,
        'stock' => 0,
        'created_at' => ms13Day(20, 9),
    ]);
    Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'status' => ProductStatus::Active,
        'stock' => 4,
        'created_at' => ms13Day(19, 8),
    ]);
    Product::factory()->create([
        'seller_id' => $seller->id,
        'category_id' => $category->id,
        'status' => ProductStatus::Inactive,
        'stock' => 0,
        'created_at' => ms13Day(20, 10),
    ]);
    Product::factory()->create([
        'seller_id' => $suspendedSellerUser->id,
        'category_id' => $category->id,
        'status' => ProductStatus::Active,
        'stock' => 0,
        'created_at' => ms13Day(20, 11),
    ]);

    $completed = Order::factory()->create([
        'buyer_id' => User::factory()->create()->id,
        'seller_id' => $seller->id,
        'total_amount' => 50000,
        'status' => OrderStatus::Completed,
        'created_at' => ms13Day(19, 10),
    ]);
    OrderStatusHistory::factory()->create([
        'order_id' => $completed->id,
        'previous_status' => OrderStatus::Processing,
        'new_status' => OrderStatus::Completed,
        'created_at' => ms13Day(20, 10),
    ]);

    $pendingToday = Order::factory()->create([
        'buyer_id' => User::factory()->create()->id,
        'seller_id' => $seller->id,
        'total_amount' => 20000,
        'status' => OrderStatus::Pending,
        'created_at' => ms13Day(20, 11),
    ]);
    OrderStatusHistory::factory()->create([
        'order_id' => $pendingToday->id,
        'new_status' => OrderStatus::Pending,
        'created_at' => ms13Day(20, 11),
    ]);

    $cancelled = Order::factory()->create([
        'buyer_id' => User::factory()->create()->id,
        'seller_id' => $seller->id,
        'total_amount' => 30000,
        'status' => OrderStatus::Cancelled,
        'created_at' => ms13Day(20, 12),
    ]);
    OrderStatusHistory::factory()->create([
        'order_id' => $cancelled->id,
        'previous_status' => OrderStatus::Pending,
        'new_status' => OrderStatus::Cancelled,
        'created_at' => ms13Day(20, 12),
    ]);

    $rejected = Order::factory()->create([
        'buyer_id' => User::factory()->create()->id,
        'seller_id' => $seller->id,
        'total_amount' => 15000,
        'status' => OrderStatus::Rejected,
        'created_at' => ms13Day(20, 13),
    ]);
    OrderStatusHistory::factory()->create([
        'order_id' => $rejected->id,
        'previous_status' => OrderStatus::Pending,
        'new_status' => OrderStatus::Rejected,
        'created_at' => ms13Day(20, 13),
    ]);

    $pendingTomorrow = Order::factory()->create([
        'buyer_id' => User::factory()->create()->id,
        'seller_id' => $seller->id,
        'total_amount' => 9000,
        'status' => OrderStatus::Pending,
        'created_at' => ms13Day(21, 9),
    ]);
    OrderStatusHistory::factory()->create([
        'order_id' => $pendingTomorrow->id,
        'new_status' => OrderStatus::Pending,
        'created_at' => ms13Day(21, 9),
    ]);

    $completedYesterday = Order::factory()->create([
        'buyer_id' => User::factory()->create()->id,
        'seller_id' => $seller->id,
        'total_amount' => 77000,
        'status' => OrderStatus::Completed,
        'created_at' => ms13Day(18, 10),
    ]);
    OrderStatusHistory::factory()->create([
        'order_id' => $completedYesterday->id,
        'previous_status' => OrderStatus::Processing,
        'new_status' => OrderStatus::Completed,
        'created_at' => ms13Day(19, 10),
    ]);

    Report::factory()->create([
        'reporter_id' => $seller->id,
        'product_id' => Product::query()->firstOrFail()->id,
        'reason' => ReportReason::Other,
        'status' => ReportStatus::Open,
        'created_at' => ms13Day(20, 14),
    ]);
    Report::factory()->create([
        'reporter_id' => $seller->id,
        'product_id' => Product::query()->firstOrFail()->id,
        'reason' => ReportReason::Other,
        'status' => ReportStatus::Resolved,
    ]);

    $metric = app(BuildDailyMetric::class)->handle('2026-12-20');

    expect($metric->date)->toBe('2026-12-20')
        ->and($metric->new_users)->toBe(2)
        ->and($metric->new_products)->toBe(4)
        ->and($metric->orders_created)->toBe(3)
        ->and($metric->orders_completed)->toBe(1)
        ->and($metric->orders_cancelled)->toBe(1)
        ->and($metric->orders_rejected)->toBe(1)
        ->and($metric->gmv)->toBe(50000)
        ->and($metric->active_products)->toBe(3)
        ->and($metric->out_of_stock_products)->toBe(1)
        ->and($metric->pending_orders)->toBe(2)
        ->and($metric->active_sellers)->toBe(2)
        ->and($metric->open_reports)->toBe(1)
        ->and($activeSellerProfile->fresh()->status)->toBe(SellerStatus::Active);
});

test('rebuilding the same date updates the same row idempotently', function () {
    $this->travelTo(ms13Day(23, 10));

    $build = app(BuildDailyMetric::class);
    $first = $build->handle('2026-12-20');

    User::factory()->create(['created_at' => ms13Day(20)]);

    $second = $build->handle('2026-12-20');

    expect(AnalyticsDailyMetric::query()->count())->toBe(1)
        ->and($second->date)->toBe($first->date)
        ->and($second->new_users)->toBe(1);
});

test('rejects invalid future and out of retention dates', function (string $date) {
    $this->travelTo(ms13Day(23, 10));

    expect(fn () => app(BuildDailyMetric::class)->handle($date))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'invalid format' => ['2026-12-1'],
    'invalid calendar date' => ['2026-02-30'],
    'non date' => ['kemarin'],
    'future date' => ['2026-12-24'],
    'older than retention' => ['2025-12-22'],
]);

test('accepts the retention boundary date', function () {
    $this->travelTo(ms13Day(23, 10));

    $metric = app(BuildDailyMetric::class)->handle('2025-12-23');

    expect($metric->date)->toBe('2025-12-23');
});

test('prunes only metrics older than the retention boundary', function () {
    $this->travelTo(ms13Day(23, 10));

    foreach (['2026-12-23', '2026-12-22', '2025-12-23', '2025-12-22', '2025-11-01'] as $date) {
        AnalyticsDailyMetric::query()->create(['date' => $date]);
    }

    $deleted = app(PruneDailyMetrics::class)->handle();

    expect($deleted)->toBe(2)
        ->and(AnalyticsDailyMetric::query()->orderByDesc('date')->pluck('date')->all())
        ->toBe(['2026-12-23', '2026-12-22', '2025-12-23']);
});

test('runs the analytics commands with exit codes and stored output', function () {
    $this->travelTo(ms13Day(23, 10));

    $this->artisan('analytics:build-daily', ['date' => '2026-12-20'])
        ->assertExitCode(0);

    expect(AnalyticsDailyMetric::query()->whereKey('2026-12-20')->exists())->toBeTrue();

    $this->artisan('analytics:build-daily', ['date' => '2026-12-24'])
        ->assertExitCode(1);

    $this->artisan('analytics:prune')
        ->assertExitCode(0);
});

test('builds a busy day within a bounded query count', function () {
    $this->travelTo(ms13Day(23, 10));

    $seller = User::factory()->create();
    SellerProfile::factory()->create(['user_id' => $seller->id]);
    $buyer = User::factory()->create();

    $rows = [];
    for ($index = 0; $index < 90; $index++) {
        $date = $index < 60 ? ms13Day(20, 1)->addMinutes($index) : ms13Day(19, 1)->addMinutes($index);

        $rows[] = [
            'id' => (string) Str::uuid7(),
            'order_number' => 'STN-MS13-'.$index,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'total_amount' => 10000,
            'status' => OrderStatus::Pending->value,
            'payment_status' => 'unpaid',
            'notes' => null,
            'idempotency_key' => (string) Str::uuid7(),
            'created_at' => $date,
            'updated_at' => $date,
        ];
    }

    DB::table('orders')->insert($rows);

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $metric = app(BuildDailyMetric::class)->handle('2026-12-20');
    } finally {
        DB::disableQueryLog();
    }

    expect($metric->orders_created)->toBe(60)
        ->and($metric->pending_orders)->toBe(90)
        ->and(count(DB::getQueryLog()))->toBeLessThanOrEqual(15);
});
