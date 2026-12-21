<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

class CancelOrderRequest extends OrderFormRequest
{
    protected const ?string AUTHORIZE_ACTION = 'cancelAsBuyer';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
