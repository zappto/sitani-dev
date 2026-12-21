<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Product;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'product_id' => Product::factory(),
            'product_name' => fake()->words(2, true),
            'reason' => ReportReason::NotAsDescribed,
            'details' => fake()->sentence(),
            'status' => ReportStatus::Open,
            'admin_note' => null,
            'handled_by' => null,
            'handled_at' => null,
        ];
    }
}
