<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Data\ReportData;
use App\Enums\ReportStatus;
use App\Models\Product;
use App\Models\Report;
use App\Models\User;

final class CreateReport
{
    public function handle(User $reporter, Product $product, ReportData $data): Report
    {
        $report = new Report;
        $report->reporter_id = $reporter->id;
        $report->product_id = $product->id;
        $report->product_name = $product->name;
        $report->reason = $data->reason;
        $report->details = $data->details;
        $report->status = ReportStatus::Open;
        $report->save();

        return $report;
    }
}
