<?php

declare(strict_types=1);

namespace App\Actions\Category;

use App\Data\CategoryData;
use App\Enums\CategoryStatus;
use App\Models\Category;

final class CreateCategory
{
    public function handle(CategoryData $data): Category
    {
        $category = new Category([
            'name' => $data->name,
            'description' => $data->description,
        ]);
        $category->status = CategoryStatus::Active;
        $category->save();

        return $category;
    }
}
