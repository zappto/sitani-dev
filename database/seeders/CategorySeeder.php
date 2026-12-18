<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CategoryStatus;
use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Beras dan hasil pangan' => 'Beras, jagung, dan bahan pangan pokok.',
            'Sayuran' => 'Sayuran segar dan hasil kebun.',
            'Buah-buahan' => 'Buah segar dan olahan buah.',
            'Hasil perkebunan' => 'Kopi, kakao, kelapa, dan hasil perkebunan.',
            'Produk pertanian lainnya' => 'Produk pertanian lain yang belum tercakup.',
        ];

        foreach ($categories as $name => $description) {
            Category::query()->firstOrCreate(
                ['name' => $name],
                [
                    'description' => $description,
                    'status' => CategoryStatus::Active,
                ],
            );
        }
    }
}
