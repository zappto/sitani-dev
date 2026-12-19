<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Catalog\ListCatalogProducts;
use App\Data\CatalogSearchData;
use App\Http\Requests\Catalog\CatalogRequest;
use App\Http\Resources\CatalogProductResource;
use App\Http\Resources\ProductDetailResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(CatalogRequest $request, ListCatalogProducts $listCatalogProducts): Response
    {
        $search = CatalogSearchData::fromValidated($request->validated());

        return Inertia::render('products/index', [
            'q' => $search->keyword,
            'products' => CatalogProductResource::collection($listCatalogProducts->handle($search)),
        ]);
    }

    public function show(Request $request, string $product): Response
    {
        abort_unless(Str::isUuid($product), 404);

        $model = Product::query()
            ->visibleInCatalog()
            ->select([
                'id',
                'seller_id',
                'category_id',
                'name',
                'description',
                'price',
                'unit',
                'stock',
                'image',
                'location',
                'status',
            ])
            ->with([
                'category:id,name',
                'seller:id',
                'seller.sellerProfile:id,user_id,seller_name,description,contact,location,status',
            ])
            ->find($product);

        abort_unless($model instanceof Product, 404);

        return Inertia::render('products/show', [
            'product' => (new ProductDetailResource($model))->resolve($request),
        ]);
    }
}
