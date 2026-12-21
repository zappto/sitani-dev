<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\TransformsOrderData;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class OrderResource extends JsonResource
{
    use TransformsOrderData;
}
