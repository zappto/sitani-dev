<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seller;

use App\Actions\Order\TransitionOrderStatus;
use App\Actions\Order\UpdateOrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Concerns\BuildsOrderIndexProps;
use App\Http\Controllers\Concerns\PreparesOrderDetail;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\OrderListRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Http\Requests\Order\UpdatePaymentStatusRequest;
use App\Http\Resources\OrderDetailResource;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class OrderController extends Controller
{
    use BuildsOrderIndexProps;
    use PreparesOrderDetail;

    public function index(OrderListRequest $request): Response
    {
        Gate::authorize('seller');

        $status = $request->enum('status', OrderStatus::class);

        $orders = Order::query()
            ->where('seller_id', $request->user()->id)
            ->when($status instanceof OrderStatus, function ($query) use ($status): void {
                $query->where('status', $status->value);
            })
            ->with([
                'items',
                'buyer:id,name',
            ])
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('seller/orders/index', $this->orderIndexProps($orders, $status));
    }

    public function show(Request $request, Order $order): Response
    {
        Gate::authorize('viewAsSeller', $order);

        $this->loadOrderDetail($order);

        return Inertia::render('seller/orders/show', [
            'order' => (new OrderDetailResource($order))->resolve($request),
        ]);
    }

    public function updateStatus(
        UpdateOrderStatusRequest $request,
        Order $order,
        TransitionOrderStatus $transitionOrderStatus,
    ): RedirectResponse {
        Gate::authorize('updateStatus', $order);

        $status = $request->enum('status', OrderStatus::class);
        $user = $request->user();

        if (! $status instanceof OrderStatus || ! $user instanceof User) {
            throw new LogicException('Validated order status or seller is missing.');
        }

        $transitionOrderStatus->handle($order, $status, $user);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Status pesanan berhasil diperbarui.'),
        ]);

        return to_route('seller.orders.show', $order);
    }

    public function updatePaymentStatus(
        UpdatePaymentStatusRequest $request,
        Order $order,
        UpdateOrderPaymentStatus $updateOrderPaymentStatus,
    ): RedirectResponse {
        Gate::authorize('updatePaymentStatus', $order);

        $paymentStatus = $request->enum('payment_status', PaymentStatus::class);

        if (! $paymentStatus instanceof PaymentStatus) {
            throw new LogicException('Validated payment status is missing.');
        }

        $updateOrderPaymentStatus->handle($order, $paymentStatus);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Status pembayaran berhasil diperbarui.'),
        ]);

        return to_route('seller.orders.show', $order);
    }
}
