<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\UpdateSellerStatus;
use App\Enums\SellerStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminListRequest;
use App\Http\Requests\Admin\UpdateSellerStatusRequest;
use App\Http\Resources\AdminSellerResource;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class SellerController extends Controller
{
    public function index(AdminListRequest $request): Response
    {
        Gate::authorize('admin');

        $sellers = SellerProfile::query()
            ->select(['id', 'user_id', 'seller_name', 'description', 'contact', 'location', 'status', 'created_at'])
            ->with('user:id,name,email,status')
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/sellers/index', [
            'sellers' => AdminSellerResource::collection($sellers),
        ]);
    }

    public function updateStatus(
        UpdateSellerStatusRequest $request,
        SellerProfile $sellerProfile,
        UpdateSellerStatus $updateSellerStatus,
    ): RedirectResponse {
        Gate::authorize('admin');
        Gate::authorize('manageStatus', $sellerProfile);

        $status = $request->enum('status', SellerStatus::class);
        $actor = $request->user();

        if (! $status instanceof SellerStatus || ! $actor instanceof User) {
            throw new LogicException('Validated seller status or admin is missing.');
        }

        $updateSellerStatus->handle($actor, $sellerProfile, $status);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Status Seller berhasil diperbarui.'),
        ]);

        return to_route('admin.sellers.index');
    }
}
