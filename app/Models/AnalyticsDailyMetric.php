<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $date
 * @property CarbonImmutable $dateCarbon
 * @property int $new_users
 * @property int $new_products
 * @property int $orders_created
 * @property int $orders_completed
 * @property int $orders_cancelled
 * @property int $orders_rejected
 * @property int $gmv
 * @property int $active_products
 * @property int $out_of_stock_products
 * @property int $pending_orders
 * @property int $active_sellers
 * @property int $open_reports
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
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
])]
class AnalyticsDailyMetric extends Model
{
    protected $table = 'analytics_daily_metrics';

    protected $primaryKey = 'date';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'new_users' => 'integer',
            'new_products' => 'integer',
            'orders_created' => 'integer',
            'orders_completed' => 'integer',
            'orders_cancelled' => 'integer',
            'orders_rejected' => 'integer',
            'gmv' => 'integer',
            'active_products' => 'integer',
            'out_of_stock_products' => 'integer',
            'pending_orders' => 'integer',
            'active_sellers' => 'integer',
            'open_reports' => 'integer',
        ];
    }
}
