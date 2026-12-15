<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\API\BaseApiController;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $suffix = 'admin_index:'.md5(json_encode($request->query()));

        $products = $this->rememberResource('products', $suffix, function () use ($request) {
            $query = Product::with(['category', 'images', 'primaryImage']);

            if ($request->filled('category_id')) {
                $query->where('category_id', $request->integer('category_id'));
            }

            if ($request->filled('stock_status')) {
                $query->where('stock_status', $request->input('stock_status'));
            }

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
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }

            $perPage = min(max($request->integer('per_page', 15), 1), 100);

            return $query->latest()->paginate($perPage);
        }, 15);

        return $this->successResponse($products, 'Products retrieved successfully', 200);
    }

    public function show(int|string $id): JsonResponse
    {
        $product = $this->rememberResource('products', "admin_show:{$id}", function () use ($id) {
            return Product::with(['category', 'images', 'primaryImage'])->find($id);
        }, 15);

        if (! $product) {
            return $this->errorResponse('Product not found.', 404);
        }

        return $this->successResponse($product, 'Product retrieved successfully', 200);
    }

    public function store(Request $request): JsonResponse
    {
        $this->normalizeColorsInput($request);

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:64', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:products,slug'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_percentage' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'stock_quantity' => ['sometimes', 'integer', 'min:0'],
            'stock_status' => ['sometimes', Rule::in(['available', 'sold_out'])],
            'sales_count' => ['sometimes', 'integer', 'min:0'],
            'colors' => ['nullable', 'array'],
            'colors.*' => ['string', 'max:20'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_best_seller' => ['sometimes', 'boolean'],
            'is_draft' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
        ]);

        $validated['slug'] = $this->resolveUniqueSlug(Product::class, $validated['name'], $validated['slug'] ?? null);
        $validated['brand'] = $validated['brand'] ?? 'DALILA';

        if (! isset($validated['stock_status']) && isset($validated['stock_quantity'])) {
            $validated['stock_status'] = $validated['stock_quantity'] > 0 ? 'available' : 'sold_out';
        }

        $product = DB::transaction(function () use ($request, $validated) {
            unset($validated['image'], $validated['images']);
            $product = Product::create($validated);

            $sortOrder = 0;

            if ($request->hasFile('image')) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $this->saveUploadedImage($request->file('image'), 'products'),
                    'is_primary' => true,
                    'sort_order' => $sortOrder++,
                ]);
            }

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $this->saveUploadedImage($file, 'products'),
                        'is_primary' => $sortOrder === 0,
                        'sort_order' => $sortOrder++,
                    ]);
                }
            }

            return $product;
        });

        $this->invalidateResourceCache('products', 'categories', 'cart_items', 'wishlists', 'dashboard');

        return $this->successResponse(
            $product->load(['category', 'images', 'primaryImage']),
            'Product created successfully',
            201
        );
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $product = Product::with('images')->find($id);

        if (! $product) {
            return $this->errorResponse('Product not found.', 404);
        }

        $this->normalizeColorsInput($request);

        $validated = $request->validate([
            'category_id' => ['sometimes', 'required', 'exists:categories,id'],
            'sku' => ['sometimes', 'required', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($product->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product->id)],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'discount_percentage' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'stock_quantity' => ['sometimes', 'integer', 'min:0'],
            'stock_status' => ['sometimes', Rule::in(['available', 'sold_out'])],
            'sales_count' => ['sometimes', 'integer', 'min:0'],
            'colors' => ['nullable', 'array'],
            'colors.*' => ['string', 'max:20'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_best_seller' => ['sometimes', 'boolean'],
            'is_draft' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
        ]);

        if (array_key_exists('slug', $validated) || array_key_exists('name', $validated)) {
            $sourceName = $validated['name'] ?? $product->name;
            $explicitSlug = $validated['slug'] ?? $product->slug;
            $validated['slug'] = $this->resolveUniqueSlug(Product::class, $sourceName, $explicitSlug, $product->id);
        }

        if (isset($validated['stock_quantity']) && ! isset($validated['stock_status'])) {
            $validated['stock_status'] = $validated['stock_quantity'] > 0 ? 'available' : 'sold_out';
        }

        DB::transaction(function () use ($request, $product, $validated) {
            unset($validated['image'], $validated['images']);
            $product->update($validated);

            if ($request->hasFile('image')) {
                $oldPrimary = $product->images()->where('is_primary', true)->get();
                foreach ($oldPrimary as $oldImg) {
                    $this->deletePublicFile($oldImg->image_path);
                    $oldImg->delete();
                }

                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $this->saveUploadedImage($request->file('image'), 'products'),
                    'is_primary' => true,
                    'sort_order' => 0,
                ]);
            }

            if ($request->hasFile('images')) {
                $existingGallery = $request->hasFile('image')
                    ? $product->images()->where('is_primary', false)->get()
                    : $product->images()->get();

                foreach ($existingGallery as $oldImg) {
                    $this->deletePublicFile($oldImg->image_path);
                    $oldImg->delete();
                }

                $hasPrimary = $product->images()->where('is_primary', true)->exists();
                $sortOrder = $hasPrimary ? 1 : 0;

                foreach ($request->file('images') as $index => $file) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $this->saveUploadedImage($file, 'products'),
                        'is_primary' => ! $hasPrimary && $index === 0,
                        'sort_order' => $sortOrder++,
                    ]);
                }
            }
        });

        $this->invalidateResourceCache('products', 'categories', 'cart_items', 'wishlists', 'dashboard');

        return $this->successResponse(
            $product->fresh(['category', 'images', 'primaryImage']),
            'Product updated successfully',
            200
        );
    }

    public function destroy(int|string $id): JsonResponse
    {
        $product = Product::with('images')->find($id);

        if (! $product) {
            return $this->errorResponse('Product not found.', 404);
        }

        foreach ($product->images as $image) {
            $this->deletePublicFile($image->image_path);
        }

        $product->delete();
        $this->invalidateResourceCache('products', 'categories', 'cart_items', 'wishlists', 'dashboard');

        return $this->messageResponse('Product deleted successfully', 200);
    }

    private function normalizeColorsInput(Request $request): void
    {
        if (is_string($request->input('colors'))) {
            $decoded = json_decode($request->input('colors'), true);
            if (is_array($decoded)) {
                $request->merge(['colors' => $decoded]);
            }
        }
    }
}
