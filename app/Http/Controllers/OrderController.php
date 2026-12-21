<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Order\CreateOrder;
use App\Actions\Order\TransitionOrderStatus;
use App\Data\OrderData;
use App\Enums\OrderStatus;
use App\Http\Controllers\Concerns\BuildsOrderIndexProps;
use App\Http\Controllers\Concerns\PreparesOrderDetail;
use App\Http\Requests\Order\CancelOrderRequest;
use App\Http\Requests\Order\CreateOrderRequest;
use App\Http\Requests\Order\OrderListRequest;
use App\Http\Resources\OrderDetailResource;
use App\Http\Resources\ProductDetailResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class OrderController extends Controller
{
    use BuildsOrderIndexProps;
    use PreparesOrderDetail;

    public function create(Request $request, Product $product): Response|RedirectResponse
    {
        $visibleProduct = Product::query()
            ->visibleInCatalog()
            ->whereKey($product->id)
            ->with([
                'category:id,name',
                'seller:id',
                'seller.sellerProfile:id,user_id,seller_name,description,contact,location,status',
            ])
            ->first();

        abort_unless($visibleProduct instanceof Product, 404);

        if (! $visibleProduct->isOrderable()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Stok produk tidak tersedia untuk dipesan.'),
            ]);

            return to_route('products.show', $visibleProduct);
        }

        return Inertia::render('orders/create', [
            'product' => (new ProductDetailResource($visibleProduct))->resolve($request),
            'idempotency_key' => (string) Str::uuid7(),
        ]);
    }

    public function store(CreateOrderRequest $request, CreateOrder $createOrder): RedirectResponse
    {
        $order = $createOrder->handle(
            $request->user(),
            OrderData::fromValidated($request->validated()),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Pesanan berhasil dibuat.'),
        ]);

        return to_route('orders.show', $order);
    }

    public function index(OrderListRequest $request): Response
    {
        $status = $request->enum('status', OrderStatus::class);

        $orders = Order::query()
            ->where('buyer_id', $request->user()->id)
            ->when($status instanceof OrderStatus, function (Builder $query) use ($status): void {
                $query->where('status', $status->value);
            })
            ->with([
                'items',
                'buyer:id,name,phone',
                'seller:id',
                'seller.sellerProfile:id,user_id,seller_name',
            ])
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('orders/index', $this->orderIndexProps($orders, $status));
    }

    public function show(Request $request, Order $order): Response
    {
        Gate::authorize('viewAsBuyer', $order);

        $this->loadOrderDetail($order);

        return Inertia::render('orders/show', [
            'order' => (new OrderDetailResource($order))->resolve($request),
        ]);
    }

    public function cancel(
        CancelOrderRequest $request,
        Order $order,
        TransitionOrderStatus $transitionOrderStatus,
    ): RedirectResponse {
        Gate::authorize('cancelAsBuyer', $order);

        $user = $request->user();

        if (! $user instanceof User) {
            throw new LogicException('Authenticated buyer is missing.');
        }

        $transitionOrderStatus->handle($order, OrderStatus::Cancelled, $user);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Pesanan berhasil dibatalkan.'),
        ]);

        return to_route('orders.show', $order);
    }
}
