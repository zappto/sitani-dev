<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\Report;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\Request;
use LogicException;

final class AdminReportResource extends AdminResource
{
    /** @return array<string, mixed> */
    protected function payload(Request $request): array
    {
        $report = $this->resource;

        if (! $report instanceof Report) {
            throw new LogicException('Admin report resource requires a report.');
        }

        $reporter = $report->reporter;
        $product = $report->product;
        $handledBy = $report->handledBy;
        $profile = $product instanceof Product ? $product->seller->sellerProfile : null;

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
            'product' => $product instanceof Product
                ? [
                    'id' => $product->id,
                    'name' => $product->name,
                    'status' => $product->status->value,
                    'status_label' => $product->status->label(),
                    'seller_name' => $profile instanceof SellerProfile ? $profile->seller_name : $product->seller->name,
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
