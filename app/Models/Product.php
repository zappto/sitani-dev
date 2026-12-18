<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductStatus;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property string $id
 * @property string $seller_id
 * @property string|null $category_id
 * @property string $name
 * @property string|null $description
 * @property int $price
 * @property string $unit
 * @property int $stock
 * @property string|null $image
 * @property string $location
 * @property string|null $latitude
 * @property string|null $longitude
 * @property ProductStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $seller
 * @property-read Category|null $category
 */
#[Fillable([
    'category_id',
    'name',
    'description',
    'price',
    'unit',
    'stock',
    'image',
    'location',
    'latitude',
    'longitude',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasUuids;

    protected $attributes = [
        'status' => ProductStatus::Active->value,
    ];

    public function isActive(): bool
    {
        return $this->status === ProductStatus::Active;
    }

    public function isOrderable(): bool
    {
        return $this->isActive() && $this->stock > 0;
    }

    public function imageUrl(): ?string
    {
        return $this->image !== null ? Storage::disk('public')->url($this->image) : null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'status' => ProductStatus::class,
        ];
    }
}
