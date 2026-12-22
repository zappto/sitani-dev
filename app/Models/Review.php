<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewStatus;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $order_id
 * @property string|null $product_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $rating
 * @property string|null $body
 * @property ReviewStatus $status
 * @property-read Order $order
 * @property-read Product|null $product
 */
#[Fillable(['rating', 'body'])]
class Review extends UuidModel
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => ReviewStatus::Visible->value,
    ];

    public function isVisible(): bool
    {
        return $this->status->isVisible();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'status' => ReviewStatus::class,
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(related: Order::class, foreignKey: 'order_id', ownerKey: 'id');
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(related: Product::class, foreignKey: 'product_id', ownerKey: 'id');
    }
}
