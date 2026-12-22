<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

final class TakedownReviewRequest extends AdminFormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [];
    }
}
