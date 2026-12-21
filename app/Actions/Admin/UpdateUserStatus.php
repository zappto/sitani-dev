<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateUserStatus
{
    public function __construct(private readonly RecordAuditLog $recordAuditLog) {}

    public function handle(User $actor, User $target, UserStatus $status): void
    {
        DB::transaction(function () use ($actor, $target, $status): void {
            $locked = User::query()->lockForUpdate()->findOrFail($target->id);

            if ($locked->status === $status) {
                return;
            }

            $previous = $locked->status;
            $locked->status = $status;
            $locked->save();

            $this->recordAuditLog->handle(
                $actor,
                $status === UserStatus::Suspended
                    ? AuditAction::UserSuspended
                    : AuditAction::UserActivated,
                AuditSubject::User,
                $locked->id,
                [
                    'previous_status' => $previous->value,
                    'new_status' => $status->value,
                ],
            );
        });
    }
}
