<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SellerStatus;
use App\Enums\UserStatus;
use Database\Factories\SellerProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $user_id
 * @property string $seller_name
 * @property string|null $description
 * @property string $contact
 * @property string $location
 * @property string|null $latitude
 * @property string|null $longitude
 * @property SellerStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read Collection<int, Product> $products
 */
#[Fillable(['seller_name', 'description', 'contact', 'location', 'latitude', 'longitude'])]
class SellerProfile extends Model
{
    /** @use HasFactory<SellerProfileFactory> */
    use HasFactory, HasUuids;

    protected $attributes = [
        'status' => SellerStatus::Active->value,
    ];

    public function isActive(): bool
    {
        return $this->status === SellerStatus::Active;
    }

    /**
     * @param  Builder<SellerProfile>  $query
     */
    public function scopeActiveWithActiveUser(Builder $query): void
    {
        $query->where('status', SellerStatus::Active->value)
            ->whereHas('user', static function (Builder $userQuery): void {
                $userQuery->where('status', UserStatus::Active->value);
            });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'seller_id', 'user_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SellerStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }
}
