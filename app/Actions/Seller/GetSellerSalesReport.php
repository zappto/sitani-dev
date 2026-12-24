<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Enums\OrderStatus;
use App\Enums\SalesPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use stdClass;

final class GetSellerSalesReport
{
    private const int TOP_PRODUCTS_LIMIT = 5;

    /**
     * @return array{
     *     range: array{from: string, to: string},
     *     summary: array{revenue: int, total_orders: int, completed_orders: int},
     *     top_products: list<array{product_id: string|null, product_name: string, unit: string, quantity_sold: int, revenue: int}>
     * }
     */
    public function handle(User $seller, SalesPeriod $period): array
    {
        $range = $period->range(now());
        $bounds = [$range['from'], $range['to']];

        $summary = DB::table('orders')
            ->where('seller_id', $seller->id)
            ->whereBetween('created_at', $bounds)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN total_amount ELSE 0 END), 0) AS revenue',
                [OrderStatus::Completed->value],
            )
            ->selectRaw('COUNT(*) AS total_orders')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS completed_orders',
                [OrderStatus::Completed->value],
            )
            ->first();

        $topProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.seller_id', $seller->id)
            ->where('orders.status', OrderStatus::Completed->value)
            ->whereBetween('orders.created_at', $bounds)
            ->select([
                'order_items.product_id',
                'order_items.product_name',
                'order_items.unit',
            ])
            ->selectRaw('SUM(order_items.quantity) AS quantity_sold')
            ->selectRaw('SUM(order_items.subtotal) AS revenue')
            ->groupBy('order_items.product_id', 'order_items.product_name', 'order_items.unit')
            ->orderByDesc('quantity_sold')
            ->orderByDesc('revenue')
            ->orderBy('order_items.product_name')
            ->limit(self::TOP_PRODUCTS_LIMIT)
            ->get();

        return [
            'range' => [
                'from' => $range['from']->format('Y-m-d'),
                'to' => $range['to']->format('Y-m-d'),
            ],
            'summary' => [
                'revenue' => $summary instanceof stdClass ? $this->toInt($summary->revenue ?? 0) : 0,
                'total_orders' => $summary instanceof stdClass ? $this->toInt($summary->total_orders ?? 0) : 0,
                'completed_orders' => $summary instanceof stdClass ? $this->toInt($summary->completed_orders ?? 0) : 0,
            ],
            'top_products' => array_values($topProducts->map(fn (stdClass $row): array => [
                'product_id' => is_string($row->product_id ?? null) ? $row->product_id : null,
                'product_name' => is_string($row->product_name ?? null) ? $row->product_name : '',
                'unit' => is_string($row->unit ?? null) ? $row->unit : '',
                'quantity_sold' => $this->toInt($row->quantity_sold ?? 0),
                'revenue' => $this->toInt($row->revenue ?? 0),
            ])->all()),
        ];
    }

    private function toInt(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
