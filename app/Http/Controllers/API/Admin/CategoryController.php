<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\API\BaseApiController;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $suffix = 'admin_index:'.md5(json_encode($request->query()));

        $categories = $this->rememberResource('categories', $suffix, function () use ($request) {
            $query = Category::query()->withCount('products');

            if ($request->filled('is_visible')) {
                $query->where('is_visible', filter_var($request->input('is_visible'), FILTER_VALIDATE_BOOLEAN));
            }

            if ($request->filled('is_best_seller')) {
                $query->where('is_best_seller', filter_var($request->input('is_best_seller'), FILTER_VALIDATE_BOOLEAN));
            }

            if ($request->filled('is_draft')) {
                $query->where('is_draft', filter_var($request->input('is_draft'), FILTER_VALIDATE_BOOLEAN));
            }

            if ($request->filled('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('subtitle', 'like', "%{$search}%");
                });
            }

            return $query->latest()->get();
        }, 20);

        return $this->successResponse($categories, 'Categories retrieved successfully', 200);
    }

    public function show(int|string $id): JsonResponse
    {
        $category = $this->rememberResource('categories', "admin_show:{$id}", function () use ($id) {
            return Category::with(['products.primaryImage', 'products.images'])
                ->withCount('products')
                ->find($id);
        }, 20);

        if (! $category) {
            return $this->errorResponse('Category not found.', 404);
        }

        return $this->successResponse($category, 'Category retrieved successfully', 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:categories,slug'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_best_seller' => ['sometimes', 'boolean'],
            'is_draft' => ['sometimes', 'boolean'],
        ]);

        $validated['slug'] = $this->resolveUniqueSlug(Category::class, $validated['name'], $validated['slug'] ?? null);
        $validated['brand'] = $validated['brand'] ?? 'DALILA';

        if ($request->hasFile('image')) {
            $validated['image'] = $this->saveUploadedImage($request->file('image'), 'categories');
        }

        $category = Category::create($validated);
        $this->invalidateResourceCache('categories', 'products', 'dashboard');

        return $this->successResponse($category->fresh(), 'Category created successfully', 201);
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $category = Category::find($id);

        if (! $category) {
            return $this->errorResponse('Category not found.', 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($category->id)],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_best_seller' => ['sometimes', 'boolean'],
            'is_draft' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('slug', $validated) || array_key_exists('name', $validated)) {
            $sourceName = $validated['name'] ?? $category->name;
            $explicitSlug = $validated['slug'] ?? $category->slug;
            $validated['slug'] = $this->resolveUniqueSlug(Category::class, $sourceName, $explicitSlug, $category->id);
        }

        if ($request->hasFile('image')) {
            $this->deletePublicFile($category->image);
            $validated['image'] = $this->saveUploadedImage($request->file('image'), 'categories');
        }

        $category->update($validated);
        $this->invalidateResourceCache('categories', 'products', 'dashboard');

        return $this->successResponse($category->fresh(), 'Category updated successfully', 200);
    }

    public function destroy(int|string $id): JsonResponse
    {
        $category = Category::withCount('products')->find($id);

        if (! $category) {
            return $this->errorResponse('Category not found.', 404);
        }

        if ($category->products_count > 0) {
            return $this->errorResponse(
                "Cannot delete category \"{$category->name}\" because it still has {$category->products_count} linked products. Reassign or remove them first.",
                422
            );
        }

        $this->deletePublicFile($category->image);
        $category->delete();
        $this->invalidateResourceCache('categories', 'products', 'dashboard');

        return $this->messageResponse('Category deleted successfully', 200);
    }
}
