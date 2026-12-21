<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\HandleReport;
use App\Data\ReportHandlingData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminListRequest;
use App\Http\Requests\Admin\HandleReportRequest;
use App\Http\Resources\AdminReportResource;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class ReportController extends Controller
{
    private const array RELATIONS = [
        'reporter:id,name,email',
        'product:id,name,status,seller_id',
        'product.seller:id,name',
        'product.seller.sellerProfile:id,user_id,seller_name',
        'handledBy:id,name',
    ];

    public function index(AdminListRequest $request): Response
    {
        Gate::authorize('admin');

        $reports = Report::query()
            ->select([
                'id',
                'reporter_id',
                'product_id',
                'product_name',
                'reason',
                'details',
                'status',
                'admin_note',
                'handled_by',
                'handled_at',
                'created_at',
            ])
            ->with(self::RELATIONS)
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/reports/index', [
            'reports' => AdminReportResource::collection($reports),
        ]);
    }

    public function show(Request $request, Report $report): Response
    {
        Gate::authorize('admin');

        $report->load(self::RELATIONS);

        return Inertia::render('admin/reports/show', [
            'report' => (new AdminReportResource($report))->resolve($request),
        ]);
    }

    public function update(
        HandleReportRequest $request,
        Report $report,
        HandleReport $handleReport,
    ): RedirectResponse {
        Gate::authorize('admin');
        Gate::authorize('handle', $report);

        $actor = $request->user();

        if (! $actor instanceof User) {
            throw new LogicException('Authenticated admin is missing.');
        }

        $handleReport->handle(
            $actor,
            $report,
            ReportHandlingData::fromValidated($request->validated()),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Laporan berhasil ditangani.'),
        ]);

        return to_route('admin.reports.show', $report);
    }
}
