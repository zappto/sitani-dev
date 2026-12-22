<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class TakedownReview
{
    public function __construct(private readonly RecordAuditLog $recordAuditLog) {}

    public function handle(User $actor, Review $review): void
    {
        DB::transaction(function () use ($actor, $review): void {
            $locked = Review::query()->lockForUpdate()->findOrFail($review->id);

            if ($locked->status === ReviewStatus::Hidden) {
                return;
            }

            $locked->status = ReviewStatus::Hidden;
            $locked->save();

            $this->recordAuditLog->handle(
                $actor,
                AuditAction::ReviewTakenDown,
                AuditSubject::Review,
                $locked->id,
                [
                    'previous_status' => ReviewStatus::Visible->value,
                    'new_status' => ReviewStatus::Hidden->value,
                ],
            );
        });
    }
}
