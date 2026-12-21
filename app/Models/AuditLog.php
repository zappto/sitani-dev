<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Support\Carbon;

/**
 * Catatan audit tindakan administrasi.
 *
 * @property string $id
 * @property string|null $actor_id
 * @property AuditAction $action
 * @property AuditSubject $subject_type
 * @property string $subject_id
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['actor_id', 'action', 'subject_type', 'subject_id', 'metadata'])]
class AuditLog extends UuidModel
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'action' => AuditAction::class,
            'subject_type' => AuditSubject::class,
        ];
    }
}
