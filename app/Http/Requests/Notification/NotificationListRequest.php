<?php

declare(strict_types=1);

namespace App\Http\Requests\Notification;

use App\Http\Requests\Location\RejectsUnknownQueryFields;

class NotificationListRequest extends NotificationRequest
{
    use RejectsUnknownQueryFields;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
