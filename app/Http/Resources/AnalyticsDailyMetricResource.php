<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AnalyticsDailyMetric;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AnalyticsDailyMetric
 */
final class AnalyticsDailyMetricResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var AnalyticsDailyMetric $metric */
        $metric = $this->resource;
        $date = $metric->getAttribute('date');

        return [
            'date' => $date instanceof CarbonImmutable || $date instanceof \DateTimeInterface
                ? $date->format('Y-m-d')
                : (string) $date,
            'new_users' => $metric->new_users,
            'new_products' => $metric->new_products,
            'orders_created' => $metric->orders_created,
            'orders_completed' => $metric->orders_completed,
            'orders_cancelled' => $metric->orders_cancelled,
            'orders_rejected' => $metric->orders_rejected,
            'gmv' => $metric->gmv,
            'active_products' => $metric->active_products,
            'out_of_stock_products' => $metric->out_of_stock_products,
            'pending_orders' => $metric->pending_orders,
            'active_sellers' => $metric->active_sellers,
            'open_reports' => $metric->open_reports,
        ];
    }
}
