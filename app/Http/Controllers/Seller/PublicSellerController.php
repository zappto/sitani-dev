<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seller;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductSummaryResource;
use App\Http\Resources\SellerProfileResource;
use App\Models\SellerProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicSellerController extends Controller
{
    public function show(Request $request, SellerProfile $sellerProfile): Response
    {
        abort_unless($sellerProfile->isActive() && $sellerProfile->user->isActive(), 404);

        $products = $sellerProfile->products()
            ->select(['id', 'name', 'price', 'unit', 'stock', 'image'])
            ->where('status', ProductStatus::Active)
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('sellers/show', [
            'seller' => (new SellerProfileResource($sellerProfile))->resolve($request),
            'products' => ProductSummaryResource::collection($products),
        ]);
    }
}
