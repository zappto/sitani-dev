<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Review\CreateReview;
use App\Data\ReviewData;
use App\Enums\OrderStatus;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class ReviewController extends Controller
{
    public function create(Request $request, Order $order): Response|RedirectResponse
    {
        Gate::authorize('review', $order);

        if ($order->status !== OrderStatus::Completed || $order->review()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Pesanan ini belum dapat diulas atau sudah memiliki ulasan.'),
            ]);

            return to_route('orders.show', $order);
        }

        $item = $order->items()->orderBy('created_at')->orderBy('id')->first();

        return Inertia::render('reviews/create', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'product_name' => $item?->product_name,
                'rating' => null,
            ],
        ]);
    }

    public function store(
        StoreReviewRequest $request,
        Order $order,
        CreateReview $createReview,
    ): RedirectResponse {
        $createReview->handle(
            $this->buyer($request),
            $order,
            ReviewData::fromValidated($request->validated()),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Ulasan berhasil dikirim.'),
        ]);

        return to_route('orders.show', $order);
    }

    private function buyer(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
