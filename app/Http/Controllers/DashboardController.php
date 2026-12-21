<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Http\Resources\NotificationResource;
use App\Http\Resources\OrderSummaryResource;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;
use stdClass;

class DashboardController extends Controller
{
    private const int RECENT_ORDERS_LIMIT = 5;

    private const int RECENT_NOTIFICATIONS_LIMIT = 3;

    public function index(Request $request): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new LogicException('Authenticated user is missing.');
        }

        $isSeller = $user->isSeller();

        return Inertia::render('dashboard', [
            'summary' => [
                'buyer' => $this->buyerSummary($user),
                'seller' => $isSeller ? $this->sellerSummary($user) : null,
            ],
            'buyer_recent_orders' => OrderSummaryResource::collection($this->buyerRecentOrders($user))->resolve($request),
            'seller_recent_orders' => $isSeller
                ? OrderSummaryResource::collection($this->sellerRecentOrders($user))->resolve($request)
                : [],
            'recent_notifications' => NotificationResource::collection($this->recentNotifications($user))->resolve($request),
        ]);
    }

    /**
     * @return array{total_orders: int, active_orders: int, completed_orders: int}
     */
    private function buyerSummary(User $user): array
    {
        $row = DB::table('orders')
            ->where('buyer_id', $user->id)
            ->selectRaw(
                'COUNT(*) as total_orders, COALESCE(SUM(CASE WHEN status IN (?, ?, ?, ?) THEN 1 ELSE 0 END), 0) as active_orders, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as completed_orders',
                [
                    OrderStatus::Pending->value,
                    OrderStatus::Accepted->value,
                    OrderStatus::Processing->value,
                    OrderStatus::ReadyForPickup->value,
                    OrderStatus::Completed->value,
                ],
            )
            ->first();

        return [
            'total_orders' => $this->intValue($row, 'total_orders'),
            'active_orders' => $this->intValue($row, 'active_orders'),
            'completed_orders' => $this->intValue($row, 'completed_orders'),
        ];
    }

    /**
     * @return array{active_products: int, out_of_stock_products: int, pending_orders: int, total_orders: int}
     */
    private function sellerSummary(User $user): array
    {
        $products = DB::table('products')
            ->where('seller_id', $user->id)
            ->where('status', ProductStatus::Active->value)
            ->selectRaw(
                'COUNT(*) as active_products, COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END), 0) as out_of_stock_products',
            )
            ->first();

        $orders = DB::table('orders')
            ->where('seller_id', $user->id)
            ->selectRaw(
                'COUNT(*) as total_orders, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as pending_orders',
                [OrderStatus::Pending->value],
            )
            ->first();

        return [
            'active_products' => $this->intValue($products, 'active_products'),
            'out_of_stock_products' => $this->intValue($products, 'out_of_stock_products'),
            'pending_orders' => $this->intValue($orders, 'pending_orders'),
            'total_orders' => $this->intValue($orders, 'total_orders'),
        ];
    }

    /**
     * @return Collection<int, Order>
     */
    private function buyerRecentOrders(User $user): Collection
    {
        return $this->recentOrders($user, 'buyer_id', [
            'items',
            'seller:id',
            'seller.sellerProfile:id,user_id,seller_name',
        ]);
    }

    /**
     * @return Collection<int, Order>
     */
    private function sellerRecentOrders(User $user): Collection
    {
        return $this->recentOrders($user, 'seller_id', ['items', 'buyer:id,name']);
    }

    /**
     * @param  list<string>  $relations
     * @return Collection<int, Order>
     */
    private function recentOrders(User $user, string $ownerColumn, array $relations): Collection
    {
        return Order::query()
            ->where($ownerColumn, $user->id)
            ->select([
                'id',
                'order_number',
                'buyer_id',
                'seller_id',
                'total_amount',
                'status',
                'payment_status',
                'created_at',
            ])
            ->with($relations)
            ->latest('created_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_ORDERS_LIMIT)
            ->get();
    }

    /**
     * @return Collection<int, DatabaseNotification>
     */
    private function recentNotifications(User $user): Collection
    {
        return $user->notifications()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_NOTIFICATIONS_LIMIT)
            ->get();
    }

    private function intValue(?stdClass $row, string $column): int
    {
        if (! $row instanceof stdClass) {
            return 0;
        }

        $value = $row->{$column} ?? 0;

        return is_numeric($value) ? (int) $value : 0;
    }
}
