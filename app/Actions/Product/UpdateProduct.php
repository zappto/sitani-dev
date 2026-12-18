<?php

declare(strict_types=1);

namespace App\Actions\Product;

use App\Data\ProductData;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class UpdateProduct
{
    public function __construct(private readonly StoreProductImage $storeProductImage) {}

    public function handle(Product $product, ProductData $data, ?UploadedFile $image): void
    {
        $oldImage = $product->image;
        $newImage = $image instanceof UploadedFile ? $this->storeProductImage->handle($image) : null;

        try {
            $attributes = [
                'category_id' => $data->categoryId,
                'name' => $data->name,
                'description' => $data->description,
                'price' => $data->price,
                'unit' => $data->unit,
                'stock' => $data->stock,
                'location' => $data->location,
                'latitude' => $data->latitude,
                'longitude' => $data->longitude,
            ];

            if ($newImage !== null) {
                $attributes['image'] = $newImage;
            }

            $product->fill($attributes);
            $product->save();
        } catch (Throwable $exception) {
            if ($newImage !== null) {
                Storage::disk('public')->delete($newImage);
            }

            throw $exception;
        }

        if ($newImage !== null && $oldImage !== null) {
            Storage::disk('public')->delete($oldImage);
        }
    }
}
