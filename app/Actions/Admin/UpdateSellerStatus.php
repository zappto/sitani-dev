<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Enums\SellerStatus;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateSellerStatus
{
    public function __construct(private readonly RecordAuditLog $recordAuditLog) {}

    public function handle(User $actor, SellerProfile $seller, SellerStatus $status): void
    {
        DB::transaction(function () use ($actor, $seller, $status): void {
            $locked = SellerProfile::query()
                ->whereKey($seller->id)
                ->lockForUpdate()
                ->firstOrFail();
            $previous = $locked->status;

            if ($previous === $status) {
                return;
            }

            $locked->status = $status;
            $locked->save();

            $this->recordAuditLog->handle(
                $actor,
                $status === SellerStatus::Suspended
                    ? AuditAction::SellerSuspended
                    : AuditAction::SellerActivated,
                AuditSubject::SellerProfile,
                $locked->id,
                [
                    'previous_status' => $previous->value,
                    'new_status' => $status->value,
                ],
            );
        });
    }
}
