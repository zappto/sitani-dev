<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Enums\ProductStatus;
use Illuminate\Validation\Rule;

class CreateOrderRequest extends OrderFormRequest
{
    protected const array TRIM_FIELDS = ['product_id', 'idempotency_key'];

    protected const array NULLABLE_FIELDS = ['notes'];

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'product_id' => [
                'required',
                'uuid',
                Rule::exists('products', 'id')->where('status', ProductStatus::Active->value),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['required', 'uuid'],
        ];
    }
}
