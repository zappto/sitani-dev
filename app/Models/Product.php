<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Enums\UserStatus;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeVisibleInCatalog(Builder $query): void
    {
        $query->where('status', ProductStatus::Active->value)
            ->whereHas('seller', static function (Builder $sellerQuery): void {
                $sellerQuery->where('status', UserStatus::Active->value)
                    ->where(static function (Builder $sellerQuery): void {
                        $sellerQuery->whereDoesntHave('sellerProfile')
                            ->orWhereHas('sellerProfile', static function (Builder $profileQuery): void {
                                $profileQuery->where('status', SellerStatus::Active->value);
                            });
                    });
            });
    }

    public function imageUrl(): ?string
    {
        return $this->image !== null ? Storage::disk('public')->url($this->image) : null;
    }

    public function ratingAverage(): ?float
    {
        $value = $this->getAttributes()['rating_average'] ?? null;

        return is_numeric($value) ? round((float) $value, 2) : null;
    }

    public function ratingCount(): int
    {
        $value = $this->getAttributes()['rating_count'] ?? 0;

        return is_numeric($value) ? (int) $value : 0;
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
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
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
