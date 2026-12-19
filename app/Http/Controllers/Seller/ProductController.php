<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seller;

use App\Actions\Product\CreateProduct;
use App\Actions\Product\DeactivateProduct;
use App\Actions\Product\UpdateProduct;
use App\Data\ProductData;
use App\Enums\CategoryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\ProductRequest;
use App\Http\Resources\CategoryOptionResource;
use App\Http\Resources\SellerProductResource;
use App\Http\Resources\SellerProductSummaryResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

class ProductController extends Controller
{
    private const int CATEGORY_OPTIONS_LIMIT = 100;

    public function index(Request $request): Response
    {
        Gate::authorize('seller');

        $products = $request->user()
            ->products()
            ->select([
                'id',
                'category_id',
                'name',
                'price',
                'unit',
                'stock',
                'image',
                'status',
            ])
            ->with('category:id,name')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('seller/products/index', [
            'products' => SellerProductSummaryResource::collection($products),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('seller');

        return Inertia::render('seller/products/create', [
            'categories' => $this->categoryOptions($request),
        ]);
    }

    public function store(ProductRequest $request, CreateProduct $createProduct): RedirectResponse
    {
        Gate::authorize('seller');

        $image = $request->file('image');

        if (! $image instanceof UploadedFile) {
            throw new LogicException('Validated product image is missing.');
        }

        $createProduct->handle(
            $request->user(),
            ProductData::fromValidated($request->validated()),
            $image,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Produk berhasil ditambahkan.'),
        ]);

        return to_route('seller.products.index');
    }

    public function edit(Request $request, Product $product): Response
    {
        Gate::authorize('update', $product);

        return Inertia::render('seller/products/edit', [
            'product' => (new SellerProductResource($product))->resolve($request),
            'categories' => $this->categoryOptions($request, $product),
        ]);
    }

    public function update(ProductRequest $request, Product $product, UpdateProduct $updateProduct): RedirectResponse
    {
        Gate::authorize('update', $product);

        $image = $request->file('image');

        $updateProduct->handle(
            $product,
            ProductData::fromValidated($request->validated()),
            $image instanceof UploadedFile ? $image : null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Produk berhasil diperbarui.'),
        ]);

        return to_route('seller.products.edit', $product);
    }

    public function destroy(Product $product, DeactivateProduct $deactivateProduct): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $deactivateProduct->handle($product);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Produk berhasil dinonaktifkan.'),
        ]);

        return to_route('seller.products.index');
    }

    /**
     * @return array<int, mixed>
     */
    private function categoryOptions(Request $request, ?Product $product = null): array
    {
        $categories = Category::query()
            ->where(function (Builder $query) use ($product): void {
                $query->where('status', CategoryStatus::Active->value);

                if ($product instanceof Product && $product->category_id !== null) {
                    $query->orWhere('id', $product->category_id);
                }
            })
            ->orderBy('name')
            ->limit(self::CATEGORY_OPTIONS_LIMIT)
            ->get(['id', 'name', 'status']);

        return CategoryOptionResource::collection($categories)->resolve($request);
    }
}
