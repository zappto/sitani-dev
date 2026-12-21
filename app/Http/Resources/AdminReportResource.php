<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\Report;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Report
 */
final class AdminReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Report $report */
        $report = $this->resource;
        $reporter = $report->reporter;
        $product = $report->product;
        $handledBy = $report->handledBy;
        $seller = $product instanceof Product ? $product->seller : null;
        $profile = $seller instanceof User ? $seller->sellerProfile : null;

        return [
            'id' => $report->id,
            'reason' => $report->reason->value,
            'reason_label' => $report->reason->label(),
            'details' => $report->details,
            'status' => $report->status->value,
            'status_label' => $report->status->label(),
            'admin_note' => $report->admin_note,
            'created_at' => $report->created_at?->toIso8601String(),
            'handled_at' => $report->handled_at?->toIso8601String(),
            'product_name' => $report->product_name,
            'reporter' => $reporter instanceof User
                ? [
                    'id' => $reporter->id,
                    'name' => $reporter->name,
                    'email' => $reporter->email,
                ]
                : null,
            'product' => $product instanceof Product && $seller instanceof User
                ? [
                    'id' => $product->id,
                    'name' => $product->name,
                    'status' => $product->status->value,
                    'status_label' => $product->status->label(),
                    'seller_name' => $profile instanceof SellerProfile ? $profile->seller_name : $seller->name,
                ]
                : null,
            'handled_by' => $handledBy instanceof User
                ? [
                    'id' => $handledBy->id,
                    'name' => $handledBy->name,
                ]
                : null,
        ];
    }
}
