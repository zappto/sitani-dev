<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => 'STN-'.Str::upper((string) Str::ulid()),
            'buyer_id' => User::factory(),
            'seller_id' => User::factory(),
            'total_amount' => 10000,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'notes' => null,
            'idempotency_key' => (string) Str::uuid7(),
        ];
    }
}
