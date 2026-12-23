<?php

declare(strict_types=1);

use App\Actions\Analytics\BuildDailyMetric;
use App\Actions\Analytics\PruneDailyMetrics;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('analytics:build-daily {date?}', function (): int {
    $date = $this->argument('date');
    $targetDate = is_string($date) && $date !== ''
        ? $date
        : CarbonImmutable::now('UTC')->toDateString();

    try {
        $metric = app(BuildDailyMetric::class)->handle($targetDate);
    } catch (InvalidArgumentException $exception) {
        $this->error($exception->getMessage());

        return 1;
    }

    $this->info("Metrik harian {$metric->date} tersimpan.");

    return 0;
})->purpose('Hitung dan simpan metrik agregat harian SITANI');

Artisan::command('analytics:prune', function (): int {
    $deleted = app(PruneDailyMetrics::class)->handle();

    $this->info("Metrik lama dihapus: {$deleted}.");

    return 0;
})->purpose('Hapus metrik harian yang lebih tua dari masa retensi');

Schedule::command('analytics:build-daily')->dailyAt('00:15')->withoutOverlapping();
Schedule::command('analytics:prune')->weeklyOn(1, '01:00')->withoutOverlapping();
