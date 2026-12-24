<?php

declare(strict_types=1);

use App\Enums\SalesPeriod;
use Carbon\CarbonImmutable;

test('sales period exposes labels, days, and default', function () {
    expect(SalesPeriod::Last7Days->label())->toBe('7 hari terakhir')
        ->and(SalesPeriod::Last30Days->label())->toBe('30 hari terakhir')
        ->and(SalesPeriod::Last90Days->label())->toBe('90 hari terakhir')
        ->and(SalesPeriod::Last7Days->days())->toBe(7)
        ->and(SalesPeriod::Last30Days->days())->toBe(30)
        ->and(SalesPeriod::Last90Days->days())->toBe(90)
        ->and(SalesPeriod::default())->toBe(SalesPeriod::Last30Days);
});

test('sales period options are ordered from shortest to longest', function () {
    expect(SalesPeriod::options())->toBe([
        ['value' => '7d', 'label' => '7 hari terakhir'],
        ['value' => '30d', 'label' => '30 hari terakhir'],
        ['value' => '90d', 'label' => '90 hari terakhir'],
    ]);
});

test('sales period range covers full calendar days ending today', function () {
    $today = CarbonImmutable::parse('2026-03-01 15:30:00');

    $last7 = SalesPeriod::Last7Days->range($today);
    $last30 = SalesPeriod::Last30Days->range($today);
    $last90 = SalesPeriod::Last90Days->range($today);

    expect($last7['from']->format('Y-m-d H:i:s'))->toBe('2026-02-23 00:00:00')
        ->and($last7['to']->format('Y-m-d H:i:s'))->toBe('2026-03-01 23:59:59')
        ->and($last30['from']->format('Y-m-d H:i:s'))->toBe('2026-01-31 00:00:00')
        ->and($last30['to']->format('Y-m-d H:i:s'))->toBe('2026-03-01 23:59:59')
        ->and($last90['from']->format('Y-m-d H:i:s'))->toBe('2025-12-02 00:00:00')
        ->and($last90['to']->format('Y-m-d H:i:s'))->toBe('2026-03-01 23:59:59');
});

test('sales period range handles leap year boundaries', function () {
    $today = CarbonImmutable::parse('2024-03-01 08:00:00');

    $range = SalesPeriod::Last30Days->range($today);

    expect($range['from']->format('Y-m-d H:i:s'))->toBe('2024-02-01 00:00:00')
        ->and($range['to']->format('Y-m-d H:i:s'))->toBe('2024-03-01 23:59:59');
});
