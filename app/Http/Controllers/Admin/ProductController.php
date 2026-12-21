<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\TakedownProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminListRequest;
use App\Http\Requests\Admin\TakedownProductRequest;
use App\Http\Resources\AdminProductResource;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class ProductController extends Controller
{
    public function index(AdminListRequest $request): Response
    {
        Gate::authorize('admin');

        $products = Product::query()
            ->select([
                'id',
                'seller_id',
                'category_id',
                'name',
                'price',
                'unit',
                'stock',
                'image',
                'location',
                'status',
                'created_at',
            ])
            ->with([
                'category:id,name',
                'seller:id,name',
                'seller.sellerProfile:id,user_id,seller_name,contact,location,status',
            ])
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/products/index', [
            'products' => AdminProductResource::collection($products),
        ]);
    }

    public function takedown(
        TakedownProductRequest $request,
        Product $product,
        TakedownProduct $takedownProduct,
    ): RedirectResponse {
        Gate::authorize('admin');
        Gate::authorize('moderate', $product);

        $actor = $request->user();

        if (! $actor instanceof User) {
            throw new LogicException('Authenticated admin is missing.');
        }

        $takedownProduct->handle($actor, $product);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Produk berhasil dinonaktifkan.'),
        ]);

        return to_route('admin.products.index');
    }
}
