<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Enums\OrderStatus;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends OrderFormRequest
{
    protected const ?string AUTHORIZE_ACTION = 'updateStatus';

    protected const array TRIM_FIELDS = ['status'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(OrderStatus::class)]];
    }
}
