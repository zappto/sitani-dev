<?php

declare(strict_types=1);

namespace App\Actions\Product;

use Illuminate\Http\UploadedFile;
use RuntimeException;

final class StoreProductImage
{
    public function handle(UploadedFile $image): string
    {
        $path = $image->store('products', 'public');

        if (! is_string($path)) {
            throw new RuntimeException('Gagal menyimpan foto produk.');
        }

        return $path;
    }
}
