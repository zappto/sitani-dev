<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\TakedownReview;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminListRequest;
use App\Http\Requests\Admin\TakedownReviewRequest;
use App\Http\Resources\AdminReviewResource;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class ReviewController extends Controller
{
    private const array RELATIONS = [
        'order:id,buyer_id,seller_id',
        'order.buyer:id,name',
        'order.seller:id',
        'order.seller.sellerProfile:id,user_id,seller_name',
        'product:id,name',
    ];

    public function index(AdminListRequest $request): Response
    {
        Gate::authorize('admin');

        $reviews = Review::query()
            ->select(['id', 'order_id', 'product_id', 'rating', 'body', 'status', 'created_at'])
            ->with(self::RELATIONS)
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/reviews/index', [
            'reviews' => AdminReviewResource::collection($reviews),
        ]);
    }

    public function takedown(
        TakedownReviewRequest $request,
        Review $review,
        TakedownReview $takedownReview,
    ): RedirectResponse {
        Gate::authorize('admin');
        Gate::authorize('moderate', $review);

        $actor = $request->user();

        if (! $actor instanceof User) {
            throw new LogicException('Authenticated admin is missing.');
        }

        $takedownReview->handle($actor, $review);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Ulasan berhasil disembunyikan.'),
        ]);

        return to_route('admin.reviews.index');
    }
}
