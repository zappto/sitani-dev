<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AnalyticsRequest;
use App\Http\Resources\AnalyticsDailyMetricResource;
use App\Models\AnalyticsDailyMetric;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class AnalyticsController extends Controller
{
    private const array PERIOD_OPTIONS = [7, 30, 90];

    private const int DEFAULT_PERIOD = 30;

    public function index(AnalyticsRequest $request): Response
    {
        Gate::authorize('admin');

        $validated = $request->validated();
        $period = $this->resolvePeriod($validated['period'] ?? null);
        $today = CarbonImmutable::now('UTC')->startOfDay();
        $start = $today->subDays($period - 1)->toDateString();

        $metrics = AnalyticsDailyMetric::query()
            ->whereBetween('date', [$start, $today->toDateString()])
            ->orderByDesc('date')
            ->limit($period)
            ->get();

        $latest = $metrics->first();

        return Inertia::render('admin/analytics/index', [
            'period' => $period,
            'period_options' => self::PERIOD_OPTIONS,
            'summary' => [
                'new_users' => (int) $metrics->sum('new_users'),
                'new_products' => (int) $metrics->sum('new_products'),
                'orders_created' => (int) $metrics->sum('orders_created'),
                'orders_completed' => (int) $metrics->sum('orders_completed'),
                'orders_cancelled' => (int) $metrics->sum('orders_cancelled'),
                'orders_rejected' => (int) $metrics->sum('orders_rejected'),
                'gmv' => (int) $metrics->sum('gmv'),
                'active_products' => $latest instanceof AnalyticsDailyMetric ? $latest->active_products : 0,
                'out_of_stock_products' => $latest instanceof AnalyticsDailyMetric ? $latest->out_of_stock_products : 0,
                'pending_orders' => $latest instanceof AnalyticsDailyMetric ? $latest->pending_orders : 0,
                'active_sellers' => $latest instanceof AnalyticsDailyMetric ? $latest->active_sellers : 0,
                'open_reports' => $latest instanceof AnalyticsDailyMetric ? $latest->open_reports : 0,
            ],
            'metrics' => AnalyticsDailyMetricResource::collection($metrics)->resolve($request),
        ]);
    }

    private function resolvePeriod(mixed $value): int
    {
        if (! is_numeric($value)) {
            return self::DEFAULT_PERIOD;
        }

        $period = (int) $value;

        return in_array($period, self::PERIOD_OPTIONS, true) ? $period : self::DEFAULT_PERIOD;
    }
}
