<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Enums\OrderStatus;
use App\Http\Resources\OrderSummaryResource;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

trait BuildsOrderIndexProps
{
    /**
     * @param  LengthAwarePaginator<int, Order>  $orders
     * @return array<string, mixed>
     */
    protected function orderIndexProps(
        LengthAwarePaginator $orders,
        ?OrderStatus $status,
    ): array {
        return [
            'orders' => OrderSummaryResource::collection($orders),
            'filters' => ['status' => $status?->value],
            'status_options' => OrderStatus::options(),
        ];
    }
}
