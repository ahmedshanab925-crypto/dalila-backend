<?php

namespace App\Http\Controllers\API;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends BaseApiController
{
    /**
     * List visible storefront products with eager-loaded category and images (cached).
     */
    public function index(Request $request): JsonResponse
    {
        $suffix = 'store_index:'.md5(json_encode($request->query()));

        $products = $this->rememberResource('products', $suffix, function () use ($request) {
            $query = Product::select([
                'id',
                'category_id',
                'sku',
                'name',
                'slug',
                'brand',
                'description',
                'price',
                'discount_percentage',
                'stock_quantity',
                'stock_status',
                'sales_count',
                'colors',
                'is_visible',
                'is_best_seller',
                'is_draft',
                'created_at',
                'updated_at',
            ])
                ->with([
                    'category:id,name,slug',
                    'images:id,product_id,image_path,is_primary,sort_order',
                    'primaryImage:id,product_id,image_path,is_primary',
                ])
                ->where('is_visible', true)
                ->where('is_draft', false);

            if ($request->filled('category_id')) {
                $query->where('category_id', $request->integer('category_id'));
            }

            if ($request->filled('category_slug')) {
                $slug = $request->input('category_slug');
                $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
            }

            if ($request->filled('stock_status')) {
                $query->where('stock_status', $request->input('stock_status'));
            }

            if ($request->filled('is_best_seller')) {
                $query->where('is_best_seller', filter_var($request->input('is_best_seller'), FILTER_VALIDATE_BOOLEAN));
            }

            if ($request->filled('min_price')) {
                $query->where('price', '>=', (float) $request->input('min_price'));
            }

            if ($request->filled('max_price')) {
                $query->where('price', '<=', (float) $request->input('max_price'));
            }

            if ($request->filled('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }

            match ($request->input('sort')) {
                'price-asc', 'price_asc' => $query->orderBy('price', 'asc'),
                'price-desc', 'price_desc' => $query->orderBy('price', 'desc'),
                'best_seller', 'bestseller' => $query->orderByDesc('sales_count'),
                default => $query->latest(),
            };

            $perPage = min(max($request->integer('per_page', 15), 1), 100);

            return $query->paginate($perPage);
        }, 15);

        return $this->successResponse($products, 'Products retrieved successfully', 200);
    }

    /**
     * Show a single visible storefront product (cached).
     */
    public function show(int|string $id): JsonResponse
    {
        $product = $this->rememberResource('products', "store_show:{$id}", function () use ($id) {
            return Product::select([
                'id',
                'category_id',
                'sku',
                'name',
                'slug',
                'brand',
                'description',
                'price',
                'discount_percentage',
                'stock_quantity',
                'stock_status',
                'sales_count',
                'colors',
                'is_visible',
                'is_best_seller',
                'is_draft',
                'created_at',
                'updated_at',
            ])
                ->with([
                    'category:id,name,slug',
                    'images:id,product_id,image_path,is_primary,sort_order',
                    'primaryImage:id,product_id,image_path,is_primary',
                ])
                ->where('is_visible', true)
                ->where('is_draft', false)
                ->find($id);
        }, 15);

        if (! $product) {
            return $this->errorResponse('Product not found.', 404);
        }

        return $this->successResponse($product, 'Product retrieved successfully', 200);
    }
}
