<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Report;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('admin');

        return Inertia::render('admin/dashboard', [
            'summary' => [
                'users' => User::query()->count(),
                'active_sellers' => SellerProfile::query()
                    ->activeWithActiveUser()
                    ->count(),
                'active_products' => Product::query()->visibleInCatalog()->count(),
                'open_reports' => Report::query()
                    ->where('status', ReportStatus::Open->value)
                    ->count(),
            ],
        ]);
    }
}
