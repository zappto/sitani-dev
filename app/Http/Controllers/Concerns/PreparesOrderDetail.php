<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Models\Order;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait PreparesOrderDetail
{
    protected function loadOrderDetail(Order $order): void
    {
        $order->load([
            'items',
            'review',
            'statusHistories' => function (HasMany $query): void {
                $query->with('changedBy:id,name')
                    ->orderBy('created_at')
                    ->orderBy('id');
            },
            'buyer:id,name,phone',
            'seller:id',
            'seller.sellerProfile:id,user_id,seller_name,contact,location',
        ]);
    }
}
