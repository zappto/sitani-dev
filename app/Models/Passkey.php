<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Laravel\Passkeys\Passkey as BasePasskey;

/**
 * @property string $id
 * @property string $user_id
 */
class Passkey extends BasePasskey
{
    use HasUuids;
}
