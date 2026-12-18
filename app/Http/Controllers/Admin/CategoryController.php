<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Category\CreateCategory;
use App\Actions\Category\UpdateCategory;
use App\Data\CategoryData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('admin');

        $categories = Category::query()
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/categories/index', [
            'categories' => CategoryResource::collection($categories),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('admin');

        return Inertia::render('admin/categories/create');
    }

    public function store(CategoryRequest $request, CreateCategory $createCategory): RedirectResponse
    {
        Gate::authorize('admin');

        $createCategory->handle(CategoryData::fromValidated($request->validated()));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Kategori berhasil ditambahkan.'),
        ]);

        return to_route('admin.categories.index');
    }

    public function edit(Request $request, Category $category): Response
    {
        Gate::authorize('admin');

        return Inertia::render('admin/categories/edit', [
            'category' => (new CategoryResource($category))->resolve($request),
        ]);
    }

    public function update(CategoryRequest $request, Category $category, UpdateCategory $updateCategory): RedirectResponse
    {
        Gate::authorize('admin');

        $updateCategory->handle($category, CategoryData::fromValidated($request->validated()));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Kategori berhasil diperbarui.'),
        ]);

        return to_route('admin.categories.index');
    }
}
