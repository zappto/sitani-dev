<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class AdminResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    final public function toArray(Request $request): array
    {
        return $this->payload($request);
    }

    /**
     * @return array<string, mixed>
     */
    abstract protected function payload(Request $request): array;
}
