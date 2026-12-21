<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Enums\AuditAction;
use App\Enums\AuditSubject;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class TakedownProduct
{
    public function __construct(private readonly RecordAuditLog $recordAuditLog) {}

    public function handle(User $actor, Product $product): void
    {
        DB::transaction(function () use ($actor, $product): void {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);

            if (! $locked->isActive()) {
                return;
            }

            $previous = $locked->status;
            $locked->status = ProductStatus::Inactive;
            $locked->save();

            $this->recordAuditLog->handle(
                $actor,
                AuditAction::ProductTakenDown,
                AuditSubject::Product,
                $locked->id,
                [
                    'previous_status' => $previous->value,
                    'new_status' => ProductStatus::Inactive->value,
                    'product_name' => $locked->name,
                ],
            );
        });
    }
}
