<?php

declare(strict_types=1);

namespace App\Enums;

use Carbon\CarbonImmutable;

enum SalesPeriod: string
{
    case Last7Days = '7d';
    case Last30Days = '30d';
    case Last90Days = '90d';

    private const array LABELS = [
        '7d' => '7 hari terakhir',
        '30d' => '30 hari terakhir',
        '90d' => '90 hari terakhir',
    ];

    public function label(): string
    {
        return match ($this) {
            self::Last7Days => '7 hari terakhir',
            self::Last30Days => '30 hari terakhir',
            self::Last90Days => '90 hari terakhir',
        };
    }

    public function days(): int
    {
        return match ($this) {
            self::Last7Days => 7,
            self::Last30Days => 30,
            self::Last90Days => 90,
        };
    }

    /**
     * @return array{from: CarbonImmutable, to: CarbonImmutable}
     */
    public function range(CarbonImmutable $today): array
    {
        return [
            'from' => $today->subDays($this->days() - 1)->startOfDay(),
            'to' => $today->endOfDay(),
        ];
    }

    public static function default(): self
    {
        return self::Last30Days;
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::LABELS as $value => $label) {
            $options[] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        return $options;
    }
}
