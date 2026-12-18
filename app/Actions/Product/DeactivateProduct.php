<?php

declare(strict_types=1);

namespace App\Actions\Product;

use App\Enums\ProductStatus;
use App\Models\Product;

final class DeactivateProduct
{
    public function handle(Product $product): void
    {
        if ($product->status === ProductStatus::Inactive) {
            return;
        }

        $product->status = ProductStatus::Inactive;
        $product->save();
    }
}
