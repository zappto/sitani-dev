<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seller;

use App\Actions\Seller\GetSellerSalesReport;
use App\Enums\SalesPeriod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\SellerReportRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class ReportController extends Controller
{
    public function index(SellerReportRequest $request, GetSellerSalesReport $report): Response
    {
        Gate::authorize('seller');

        $user = $request->user();

        if (! $user instanceof User) {
            throw new LogicException('Authenticated seller is missing.');
        }

        $period = $request->enum('period', SalesPeriod::class) ?? SalesPeriod::default();
        $data = $report->handle($user, $period);

        return Inertia::render('seller/reports/index', [
            'period' => $period->value,
            'period_options' => SalesPeriod::options(),
            'range' => $data['range'],
            'summary' => $data['summary'],
            'top_products' => $data['top_products'],
        ]);
    }
}
