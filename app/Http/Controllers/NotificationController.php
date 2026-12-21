<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Notification\MarkNotificationReadRequest;
use App\Http\Requests\Notification\NotificationListRequest;
use App\Http\Resources\NotificationResource;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class NotificationController extends Controller
{
    public function index(NotificationListRequest $request): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new LogicException('Authenticated user is missing.');
        }

        $notifications = $user->notifications()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('notifications/index', [
            'notifications' => NotificationResource::collection($notifications),
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markRead(MarkNotificationReadRequest $request, string $notification): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new LogicException('Authenticated user is missing.');
        }

        abort_unless(Str::isUuid($notification), 404);

        $model = $user->notifications()->whereKey($notification)->first();

        abort_unless($model instanceof DatabaseNotification, 404);

        $model->markAsRead();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Notifikasi ditandai sudah dibaca.'),
        ]);

        return back();
    }

    public function markAllRead(MarkNotificationReadRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new LogicException('Authenticated user is missing.');
        }

        $user->unreadNotifications()->update(['read_at' => now()]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Semua notifikasi ditandai sudah dibaca.'),
        ]);

        return back();
    }
}
