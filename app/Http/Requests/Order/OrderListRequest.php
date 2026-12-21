<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Enums\OrderStatus;
use App\Http\Requests\Location\RejectsUnknownQueryFields;
use Illuminate\Validation\Rule;

class OrderListRequest extends OrderFormRequest
{
    use RejectsUnknownQueryFields;

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ];
    }

    protected const array NULLABLE_FIELDS = ['status'];

    protected const array TRIM_FIELDS = ['page'];
}
