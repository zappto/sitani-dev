<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Support\NotificationContent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;
use LogicException;

final class NotificationResource extends JsonResource
{
    /**
     * @phpstan-return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $notification = $this->resource;

        if (! $notification instanceof DatabaseNotification) {
            throw new LogicException('Notification resource expected.');
        }

        $content = NotificationContent::fromData($notification->data);

        return [
            'id' => (string) $notification->getKey(),
            'kind' => $content['kind'],
            'title' => $content['title'],
            'message' => $content['message'],
            'url' => $content['url'],
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}
