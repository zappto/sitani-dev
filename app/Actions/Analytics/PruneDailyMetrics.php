<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Models\AnalyticsDailyMetric;
use Carbon\CarbonImmutable;

final class PruneDailyMetrics
{
    public function handle(int $retentionDays = BuildDailyMetric::RETENTION_DAYS): int
    {
        $cutoff = CarbonImmutable::now('UTC')
            ->startOfDay()
            ->subDays($retentionDays)
            ->toDateString();

        return AnalyticsDailyMetric::query()
            ->where('date', '<', $cutoff)
            ->delete();
    }
}
