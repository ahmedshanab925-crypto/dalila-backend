<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\API\StoreWishlistRequest;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends BaseApiController
{
    /**
     * List wishlist items for the authenticated user (cached).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $suffix = "index:user:{$user->id}";

        $wishlists = $this->rememberResource('wishlists', $suffix, function () use ($user) {
            return Wishlist::with([
                'product:id,category_id,sku,name,slug,price,discount_percentage,stock_quantity,stock_status',
                'product.category:id,name,slug',
                'product.primaryImage:id,product_id,image_path,is_primary',
            ])
                ->where('user_id', $user->id)
                ->latest()
                ->get();
        }, 10);

        return $this->successResponse($wishlists, 'Wishlists retrieved successfully', 200);
    }

    /**
     * Show a single wishlist entry owned by the authenticated user.
     */
    public function show(Request $request, int|string $id): JsonResponse
    {
        $wishlist = $this->rememberResource('wishlists', "show:{$id}", function () use ($id) {
            return Wishlist::with(['product.category', 'product.primaryImage'])->find($id);
        }, 10);

        if (! $wishlist) {
            return $this->errorResponse('Wishlist item not found.', 404);
        }

        if ((int) data_get($wishlist, 'user_id') !== (int) $request->user()->id) {
            return $this->errorResponse('Forbidden.', 403);
        }

        return $this->successResponse($wishlist, 'Wishlist item retrieved successfully', 200);
    }

    /**
     * Add a product to the authenticated user's wishlist (idempotent).
     */
    public function store(StoreWishlistRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $product = Product::findOrFail($validated['product_id']);

        if (! $product->is_visible || $product->is_draft) {
            return $this->errorResponse('Product is not available.', 422);
        }

        $wishlist = Wishlist::firstOrCreate([
            'user_id' => (int) $request->user()->id,
            'product_id' => $product->id,
        ]);

        $this->invalidateResourceCache('wishlists');

        return $this->successResponse(
            $wishlist->fresh(['product.category', 'product.primaryImage']),
            'Wishlist item added successfully',
            201
        );
    }

    /**
     * Update a wishlist entry (strictly owned by current user).
     */
    public function update(StoreWishlistRequest $request, int|string $id): JsonResponse
    {
        $wishlist = Wishlist::find($id);

        if (! $wishlist) {
            return $this->errorResponse('Wishlist item not found.', 404);
        }

        if ((int) $wishlist->user_id !== (int) $request->user()->id) {
            return $this->errorResponse('Forbidden.', 403);
        }

        $wishlist->update($request->validated());
        $this->invalidateResourceCache('wishlists');

        return $this->successResponse(
            $wishlist->fresh(['product.category', 'product.primaryImage']),
            'Wishlist item updated successfully',
            200
        );
    }

    /**
     * Remove an item from the wishlist in MySQL (strictly owned by current user).
     */
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $wishlist = Wishlist::find($id);

        if (! $wishlist) {
            return $this->errorResponse('Wishlist item not found.', 404);
        }

        if ((int) $wishlist->user_id !== (int) $request->user()->id) {
            return $this->errorResponse('Forbidden.', 403);
        }

        $wishlist->delete();
        $this->invalidateResourceCache('wishlists');

        return $this->messageResponse('Wishlist item deleted successfully', 200);
    }
}
