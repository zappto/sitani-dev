<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Data\ReportHandlingData;
use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class HandleReport
{
    public function __construct(private readonly RecordAuditLog $recordAuditLog) {}

    public function handle(User $actor, Report $report, ReportHandlingData $data): void
    {
        DB::transaction(function () use ($actor, $report, $data): void {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);

            if (! $locked->status->isOpen()) {
                throw ValidationException::withMessages([
                    'status' => __('Laporan sudah ditangani.'),
                ]);
            }

            if (! in_array($data->status, ReportStatus::adminTargets(), true)) {
                throw ValidationException::withMessages([
                    'status' => __('Status laporan tidak valid.'),
                ]);
            }

            $previous = $locked->status;
            $locked->status = $data->status;
            $locked->admin_note = $data->note;
            $locked->handled_by = $actor->id;
            $locked->handled_at = now();
            $locked->save();

            $this->recordAuditLog->handle(
                $actor,
                $data->status === ReportStatus::Resolved
                    ? AuditAction::ReportResolved
                    : AuditAction::ReportDismissed,
                AuditSubject::Report,
                $locked->id,
                [
                    'previous_status' => $previous->value,
                    'new_status' => $data->status->value,
                ],
            );
        });
    }
}
