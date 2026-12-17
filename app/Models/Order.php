<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $buyer_id
 * @property string $seller_id
 */
class Order extends Model
{
    use HasUuids;
}
