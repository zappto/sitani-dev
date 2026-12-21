<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Report\CreateReport;
use App\Data\ReportData;
use App\Enums\ReportReason;
use App\Http\Requests\Report\CreateReportRequest;
use App\Http\Resources\ReportProductResource;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class ReportController extends Controller
{
    public function create(Request $request, Product $product): Response
    {
        $this->ensureVisible($product);
        Gate::authorize('report', $product);
        $product->load(['seller:id', 'seller.sellerProfile:id,user_id,seller_name']);

        return Inertia::render('reports/create', [
            'product' => (new ReportProductResource($product))->resolve($request),
            'reason_options' => ReportReason::options(),
        ]);
    }

    public function store(
        CreateReportRequest $request,
        Product $product,
        CreateReport $createReport,
    ): RedirectResponse {
        $this->ensureVisible($product);
        Gate::authorize('report', $product);

        $user = $request->user();

        if (! $user instanceof User) {
            throw new LogicException('Authenticated reporter is missing.');
        }

        $createReport->handle(
            $user,
            $product,
            ReportData::fromValidated($request->validated()),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Laporan berhasil dikirim. Admin akan meninjaunya.'),
        ]);

        return to_route('products.show', $product);
    }

    private function ensureVisible(Product $product): void
    {
        abort_unless(
            Product::query()->visibleInCatalog()->whereKey($product->id)->exists(),
            404,
        );
    }
}
