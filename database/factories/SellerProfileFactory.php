<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SellerStatus;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SellerProfile>
 */
class SellerProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'seller_name' => fake()->company(),
            'description' => fake()->sentence(),
            'contact' => '081234567890',
            'location' => fake()->city(),
            'latitude' => -6.9932,
            'longitude' => 110.4203,
            'status' => SellerStatus::Active,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => [
            'status' => SellerStatus::Suspended,
        ]);
    }
}
