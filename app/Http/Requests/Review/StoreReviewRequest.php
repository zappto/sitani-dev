<?php

declare(strict_types=1);

namespace App\Http\Requests\Review;

use App\Http\Requests\Order\OrderFormRequest;

final class StoreReviewRequest extends OrderFormRequest
{
    protected const ?string AUTHORIZE_ACTION = 'review';

    protected const array NULLABLE_FIELDS = ['body'];

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'rating' => ['bail', 'required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
