<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Enums\OrderStatus;
use App\Enums\ReportStatus;
use App\Models\AnalyticsDailyMetric;
use App\Models\Product;
use App\Models\SellerProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class BuildDailyMetric
{
    public const int RETENTION_DAYS = 365;

    public function handle(string $date): AnalyticsDailyMetric
    {
        $day = $this->parseDay($date);
        $today = CarbonImmutable::now('UTC')->startOfDay();

        if ($day->greaterThan($today)) {
            throw new InvalidArgumentException('Tanggal metrik tidak boleh di masa depan.');
        }

        if ($day->lessThan($today->subDays(self::RETENTION_DAYS))) {
            throw new InvalidArgumentException('Tanggal metrik berada di luar retensi 365 hari.');
        }

        $start = $day;
        $end = $day->addDay();
        $events = $this->eventMetrics($start, $end);
        $snapshot = $this->snapshotMetrics();

        return DB::transaction(static fn (): AnalyticsDailyMetric => AnalyticsDailyMetric::query()->updateOrCreate(
            ['date' => $day->toDateString()],
            [...$events, ...$snapshot],
        ));
    }

    private function parseDay(string $date): CarbonImmutable
    {
        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'UTC');

        if (! $parsed instanceof CarbonImmutable || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Tanggal metrik harus berformat Y-m-d dan valid.');
        }

        return $parsed;
    }

    /**
     * @return array{new_users: int, new_products: int, orders_created: int, orders_completed: int, orders_cancelled: int, orders_rejected: int, gmv: int}
     */
    private function eventMetrics(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $newUsers = DB::table('users')
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->count();
        $newProducts = DB::table('products')
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->count();
        $ordersCreated = DB::table('orders')
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->count();

        $statusCounts = DB::table('order_status_histories')
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->whereIn('new_status', [
                OrderStatus::Completed->value,
                OrderStatus::Cancelled->value,
                OrderStatus::Rejected->value,
            ])
            ->selectRaw('new_status, COUNT(DISTINCT order_id) as aggregate')
            ->groupBy('new_status')
            ->pluck('aggregate', 'new_status');

        $completedOrderIds = DB::table('order_status_histories')
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->where('new_status', OrderStatus::Completed->value)
            ->select('order_id');
        $gmv = DB::table('orders')
            ->whereIn('id', $completedOrderIds)
            ->sum('total_amount');

        return [
            'new_users' => $newUsers,
            'new_products' => $newProducts,
            'orders_created' => $ordersCreated,
            'orders_completed' => $this->statusCount($statusCounts, OrderStatus::Completed),
            'orders_cancelled' => $this->statusCount($statusCounts, OrderStatus::Cancelled),
            'orders_rejected' => $this->statusCount($statusCounts, OrderStatus::Rejected),
            'gmv' => (int) $gmv,
        ];
    }

    /**
     * @return array{active_products: int, out_of_stock_products: int, pending_orders: int, active_sellers: int, open_reports: int}
     */
    private function snapshotMetrics(): array
    {
        $productRow = Product::query()
            ->visibleInCatalog()
            ->toBase()
            ->selectRaw('COUNT(*) as active_products, COALESCE(SUM(CASE WHEN products.stock = 0 THEN 1 ELSE 0 END), 0) as out_of_stock_products')
            ->first();

        $activeSellers = SellerProfile::query()
            ->activeWithActiveUser()
            ->count();
        $pendingOrders = DB::table('orders')
            ->where('status', OrderStatus::Pending->value)
            ->count();
        $openReports = DB::table('reports')
            ->where('status', ReportStatus::Open->value)
            ->count();

        return [
            'active_products' => $this->intColumn($productRow, 'active_products'),
            'out_of_stock_products' => $this->intColumn($productRow, 'out_of_stock_products'),
            'pending_orders' => $pendingOrders,
            'active_sellers' => $activeSellers,
            'open_reports' => $openReports,
        ];
    }

    /**
     * @param  Collection<string, mixed>  $counts
     */
    private function statusCount(Collection $counts, OrderStatus $status): int
    {
        $value = $counts->get($status->value);

        return is_numeric($value) ? (int) $value : 0;
    }

    private function intColumn(?object $row, string $column): int
    {
        if ($row === null) {
            return 0;
        }

        $value = get_object_vars($row)[$column] ?? 0;

        return is_numeric($value) ? (int) $value : 0;
    }
}
