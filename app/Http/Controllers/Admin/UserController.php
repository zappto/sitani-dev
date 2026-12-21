<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\UpdateUserStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminListRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Http\Resources\AdminUserDetailResource;
use App\Http\Resources\AdminUserSummaryResource;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class UserController extends Controller
{
    public function index(AdminListRequest $request): Response
    {
        Gate::authorize('admin');

        $users = User::query()
            ->select(['id', 'name', 'email', 'role', 'status', 'created_at'])
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/users/index', [
            'users' => AdminUserSummaryResource::collection($users),
        ]);
    }

    public function show(Request $request, User $user): Response
    {
        Gate::authorize('admin');

        $actor = $request->user();

        if (! $actor instanceof User) {
            throw new LogicException('Authenticated admin is missing.');
        }

        $user->load('sellerProfile');

        return Inertia::render('admin/users/show', [
            'user' => (new AdminUserDetailResource($user))->resolve($request),
            'can_update_status' => $actor->can('manageStatus', $user),
        ]);
    }

    public function updateStatus(
        UpdateUserStatusRequest $request,
        User $user,
        UpdateUserStatus $updateUserStatus,
    ): RedirectResponse {
        Gate::authorize('admin');
        Gate::authorize('manageStatus', $user);

        $status = $request->enum('status', UserStatus::class);
        $actor = $request->user();

        if (! $status instanceof UserStatus || ! $actor instanceof User) {
            throw new LogicException('Validated user status or admin is missing.');
        }

        $updateUserStatus->handle($actor, $user, $status);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Status pengguna berhasil diperbarui.'),
        ]);

        return to_route('admin.users.show', $user);
    }
}
