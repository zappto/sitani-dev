<?php

declare(strict_types=1);

namespace App\Actions\Product;

use App\Data\ProductData;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class CreateProduct
{
    public function __construct(private readonly StoreProductImage $storeProductImage) {}

    public function handle(User $seller, ProductData $data, UploadedFile $image): Product
    {
        $path = $this->storeProductImage->handle($image);

        try {
            $product = new Product([
                'category_id' => $data->categoryId,
                'name' => $data->name,
                'description' => $data->description,
                'price' => $data->price,
                'unit' => $data->unit,
                'stock' => $data->stock,
                'location' => $data->location,
                'latitude' => $data->latitude,
                'longitude' => $data->longitude,
                'image' => $path,
            ]);
            $product->seller_id = $seller->id;
            $product->status = ProductStatus::Active;
            $product->save();

            return $product;
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);

            throw $exception;
        }
    }
}
