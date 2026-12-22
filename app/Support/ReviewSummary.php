<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ReviewStatus;
use Illuminate\Support\Facades\DB;

final class ReviewSummary
{
    /**
     * @return array{rating_average: float|null, rating_count: int}
     */
    public static function forSeller(string $sellerId): array
    {
        $row = DB::table('reviews')
            ->join('orders', 'orders.id', '=', 'reviews.order_id')
            ->where('orders.seller_id', $sellerId)
            ->where('reviews.status', ReviewStatus::Visible->value)
            ->selectRaw('COUNT(*) as count_value, AVG(reviews.rating) as average_value')
            ->first();

        $result = (array) ($row ?? []);
        $count = (int) ($result['count_value'] ?? 0);
        $averageValue = $result['average_value'] ?? null;

        return [
            'rating_average' => $count > 0 && is_numeric($averageValue)
                ? round((float) $averageValue, 2)
                : null,
            'rating_count' => $count,
        ];
    }
}
