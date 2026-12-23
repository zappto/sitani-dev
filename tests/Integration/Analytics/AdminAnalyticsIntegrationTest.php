<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AnalyticsDailyMetric;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

function ms13AnalyticsAdmin(): User
{
    return User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function ms13AnalyticsMetric(string $date, array $overrides = []): AnalyticsDailyMetric
{
    return AnalyticsDailyMetric::query()->create(array_merge([
        'date' => $date,
        'new_users' => 0,
        'new_products' => 0,
        'orders_created' => 0,
        'orders_completed' => 0,
        'orders_cancelled' => 0,
        'orders_rejected' => 0,
        'gmv' => 0,
        'active_products' => 0,
        'out_of_stock_products' => 0,
        'pending_orders' => 0,
        'active_sellers' => 0,
        'open_reports' => 0,
    ], $overrides));
}

beforeEach(function () {
    $this->withoutVite();
    $this->travelTo(CarbonImmutable::create(2026, 12, 23, 12, 0, 0, 'UTC'));
});

test('analytics page is restricted to active admins', function () {
    $this->get(route('admin.analytics.index'))->assertRedirect(route('login'));

    $buyer = User::factory()->create();
    $this->actingAs($buyer)->get(route('admin.analytics.index'))->assertForbidden();

    $seller = User::factory()->create();
    $this->actingAs($seller)->get(route('admin.analytics.index'))->assertForbidden();

    $suspendedAdmin = User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Suspended,
    ]);
    $this->actingAs($suspendedAdmin)->get(route('admin.analytics.index'))->assertRedirect(route('login'));

    $admin = ms13AnalyticsAdmin();
    $this->actingAs($admin)->get(route('admin.analytics.index'))->assertOk();
});

test('admin analytics returns summary and metrics for the selected period', function () {
    ms13AnalyticsMetric('2026-12-23', [
        'new_users' => 2,
        'new_products' => 1,
        'orders_created' => 3,
        'orders_completed' => 1,
        'gmv' => 50000,
        'active_products' => 7,
        'out_of_stock_products' => 2,
        'pending_orders' => 4,
        'active_sellers' => 3,
        'open_reports' => 1,
    ]);
    ms13AnalyticsMetric('2026-12-20', [
        'new_users' => 1,
        'new_products' => 2,
        'orders_created' => 2,
        'orders_completed' => 2,
        'orders_cancelled' => 1,
        'orders_rejected' => 1,
        'gmv' => 30000,
        'active_products' => 99,
        'pending_orders' => 99,
    ]);
    ms13AnalyticsMetric('2026-11-30', [
        'new_users' => 4,
        'orders_created' => 1,
    ]);
    ms13AnalyticsMetric('2026-11-01', [
        'new_users' => 10,
        'active_products' => 50,
    ]);
    ms13AnalyticsMetric('2026-09-01', [
        'new_users' => 100,
    ]);

    $admin = ms13AnalyticsAdmin();

    $default = $this->actingAs($admin)->get(route('admin.analytics.index'))->assertOk();

    $default->assertInertia(fn (Assert $page) => $page
        ->component('admin/analytics/index')
        ->where('period', 30)
        ->where('period_options', [7, 30, 90])
        ->where('summary.new_users', 7)
        ->where('summary.new_products', 3)
        ->where('summary.orders_created', 6)
        ->where('summary.orders_completed', 3)
        ->where('summary.orders_cancelled', 1)
        ->where('summary.orders_rejected', 1)
        ->where('summary.gmv', 80000)
        ->where('summary.active_products', 7)
        ->where('summary.out_of_stock_products', 2)
        ->where('summary.pending_orders', 4)
        ->where('summary.active_sellers', 3)
        ->where('summary.open_reports', 1)
        ->has('metrics', 3)
        ->where('metrics.0.date', '2026-12-23')
        ->where('metrics.1.date', '2026-12-20')
        ->where('metrics.2.date', '2026-11-30'),
    );

    $week = $this->actingAs($admin)->get(route('admin.analytics.index', ['period' => 7]))->assertOk();

    $week->assertInertia(fn (Assert $page) => $page
        ->where('period', 7)
        ->where('summary.new_users', 3)
        ->where('summary.orders_created', 5)
        ->where('summary.gmv', 80000)
        ->where('summary.active_products', 7)
        ->has('metrics', 2),
    );

    $quarter = $this->actingAs($admin)->get(route('admin.analytics.index', ['period' => 90]))->assertOk();

    $quarter->assertInertia(fn (Assert $page) => $page
        ->where('period', 90)
        ->where('summary.new_users', 17)
        ->where('summary.orders_created', 6)
        ->where('summary.active_products', 7)
        ->has('metrics', 4)
        ->where('metrics.3.date', '2026-11-01'),
    );
});

test('admin analytics shows zero summary and empty metrics when no data exists', function () {
    $admin = ms13AnalyticsAdmin();

    $response = $this->actingAs($admin)->get(route('admin.analytics.index'))->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('admin/analytics/index')
        ->where('period', 30)
        ->where('summary', [
            'new_users' => 0,
            'new_products' => 0,
            'orders_created' => 0,
            'orders_completed' => 0,
            'orders_cancelled' => 0,
            'orders_rejected' => 0,
            'gmv' => 0,
            'active_products' => 0,
            'out_of_stock_products' => 0,
            'pending_orders' => 0,
            'active_sellers' => 0,
            'open_reports' => 0,
        ])
        ->has('metrics', 0),
    );
});

test('admin analytics rejects invalid periods and unknown query fields', function (array $query, string $field) {
    $admin = ms13AnalyticsAdmin();

    $this->actingAs($admin)
        ->from(route('admin.analytics.index'))
        ->get(route('admin.analytics.index', $query))
        ->assertSessionHasErrors($field);
})->with([
    'period below options' => [['period' => '10'], 'period'],
    'period not integer' => [['period' => 'tiga'], 'period'],
    'period zero' => [['period' => '0'], 'period'],
    'unknown filter' => [['sort' => 'gmv'], 'sort'],
]);

test('admin analytics exposes only aggregate fields without personal data', function () {
    ms13AnalyticsMetric('2026-12-23', ['new_users' => 1, 'orders_created' => 2]);
    $secretEmail = 'rahasia-ms13@example.com';
    $secretName = 'Rahasia Pembeli MS13';
    User::factory()->create([
        'name' => $secretName,
        'email' => $secretEmail,
        'phone' => '081399998888',
        'created_at' => CarbonImmutable::create(2026, 12, 22, 8, 0, 0, 'UTC'),
    ]);
    $admin = ms13AnalyticsAdmin();
    $admin->update(['name' => 'Admin Metrik', 'email' => 'admin-ms13@example.com']);

    $response = $this->actingAs($admin)->get(route('admin.analytics.index'))->assertOk();

    $metrics = $response->inertiaProps('metrics');
    $summary = $response->inertiaProps('summary');

    expect(array_keys($metrics[0]))->toEqualCanonicalizing([
        'date',
        'new_users',
        'new_products',
        'orders_created',
        'orders_completed',
        'orders_cancelled',
        'orders_rejected',
        'gmv',
        'active_products',
        'out_of_stock_products',
        'pending_orders',
        'active_sellers',
        'open_reports',
    ])
        ->and(array_keys($summary))->toEqualCanonicalizing([
            'new_users',
            'new_products',
            'orders_created',
            'orders_completed',
            'orders_cancelled',
            'orders_rejected',
            'gmv',
            'active_products',
            'out_of_stock_products',
            'pending_orders',
            'active_sellers',
            'open_reports',
        ])
        ->and(json_encode([$metrics, $summary]))->not->toContain($secretEmail)
        ->and(json_encode([$metrics, $summary]))->not->toContain($secretName)
        ->and(json_encode([$metrics, $summary]))->not->toContain('081399998888');
});
