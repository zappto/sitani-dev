<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Models\AuditLog;
use App\Models\User;

final class RecordAuditLog
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function handle(
        User $actor,
        AuditAction $action,
        AuditSubject $subject,
        string $subjectId,
        array $metadata = [],
    ): void {
        $log = new AuditLog;
        $log->actor_id = $actor->id;
        $log->action = $action;
        $log->subject_type = $subject;
        $log->subject_id = $subjectId;
        $log->metadata = $metadata;
        $log->save();
    }
}
