<?php

declare(strict_types=1);

namespace App\Actions\Category;

use App\Data\CategoryData;
use App\Models\Category;

final class UpdateCategory
{
    public function handle(Category $category, CategoryData $data): void
    {
        $category->fill([
            'name' => $data->name,
            'description' => $data->description,
        ]);

        if ($data->status !== null) {
            $category->status = $data->status;
        }

        $category->save();
    }
}
