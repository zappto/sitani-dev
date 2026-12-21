<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Enums\PaymentStatus;
use Illuminate\Validation\Rule;

class UpdatePaymentStatusRequest extends OrderFormRequest
{
    protected const array TRIM_FIELDS = ['payment_status'];

    protected const ?string AUTHORIZE_ACTION = 'updatePaymentStatus';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $paymentRule = ['required', Rule::enum(PaymentStatus::class)];

        return ['payment_status' => $paymentRule];
    }
}
