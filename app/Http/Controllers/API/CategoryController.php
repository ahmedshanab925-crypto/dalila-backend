<?php

namespace App\Http\Controllers\API;

use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends BaseApiController
{
    /**
     * List visible, published storefront categories with product counts (cached).
     */
    public function index(Request $request): JsonResponse
    {
        $suffix = 'store_index:'.md5(json_encode($request->query()));

        $categories = $this->rememberResource('categories', $suffix, function () use ($request) {
            $query = Category::query()
                ->select([
                    'id',
                    'name',
                    'slug',
                    'subtitle',
                    'brand',
                    'description',
                    'image',
                    'is_visible',
                    'is_best_seller',
                    'is_draft',
                    'created_at',
                    'updated_at',
                ])
                ->where('is_visible', true)
                ->where('is_draft', false)
                ->withCount(['products' => fn ($q) => $q->where('is_visible', true)->where('is_draft', false)]);

            if ($request->filled('is_best_seller')) {
                $query->where('is_best_seller', filter_var($request->input('is_best_seller'), FILTER_VALIDATE_BOOLEAN));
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

    /**
     * Show a visible storefront category with its visible products (cached).
     */
    public function show(int|string $id): JsonResponse
    {
        $category = $this->rememberResource('categories', "store_show:{$id}", function () use ($id) {
            return Category::select([
                'id',
                'name',
                'slug',
                'subtitle',
                'brand',
                'description',
                'image',
                'is_visible',
                'is_best_seller',
                'is_draft',
                'created_at',
                'updated_at',
            ])
                ->where('is_visible', true)
                ->where('is_draft', false)
                ->with([
                    'products' => fn ($q) => $q
                        ->select([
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
                        ])
                        ->where('is_visible', true)
                        ->where('is_draft', false)
                        ->with([
                            'primaryImage:id,product_id,image_path,is_primary',
                            'images:id,product_id,image_path,is_primary,sort_order',
                        ]),
                ])
                ->withCount(['products' => fn ($q) => $q->where('is_visible', true)->where('is_draft', false)])
                ->find($id);
        }, 20);

        if (! $category) {
            return $this->errorResponse('Category not found.', 404);
        }

        return $this->successResponse($category, 'Category retrieved successfully', 200);
    }
}
