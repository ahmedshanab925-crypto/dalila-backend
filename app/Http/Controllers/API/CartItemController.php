<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\API\StoreCartItemRequest;
use App\Http\Requests\API\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartItemController extends BaseApiController
{
    /**
     * List cart items for the authenticated user (cached).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $suffix = "index:user:{$user->id}";

        $items = $this->rememberResource('cart_items', $suffix, function () use ($user) {
            return CartItem::with([
                'product:id,category_id,sku,name,slug,price,discount_percentage,stock_quantity,stock_status',
                'product.category:id,name,slug',
                'product.primaryImage:id,product_id,image_path,is_primary',
            ])
                ->where('user_id', $user->id)
                ->latest()
                ->get();
        }, 10);

        return $this->successResponse($items, 'Cart items retrieved successfully', 200);
    }

    /**
     * Show a single cart item owned by the authenticated user.
     */
    public function show(Request $request, int|string $id): JsonResponse
    {
        $item = $this->rememberResource('cart_items', "show:{$id}", function () use ($id) {
            return CartItem::with([
                'product:id,category_id,sku,name,slug,price,discount_percentage,stock_quantity,stock_status',
                'product.category:id,name,slug',
                'product.primaryImage:id,product_id,image_path,is_primary',
            ])->find($id);
        }, 10);

        if (! $item) {
            return $this->errorResponse('Cart item not found.', 404);
        }

        if ((int) data_get($item, 'user_id') !== (int) $request->user()->id) {
            return $this->errorResponse('Forbidden.', 403);
        }

        return $this->successResponse($item, 'Cart item retrieved successfully', 200);
    }

    /**
     * Add a product to the authenticated user's cart (or increment quantity if same color).
     */
    public function store(StoreCartItemRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $product = Product::findOrFail($validated['product_id']);

        if (! $product->is_visible || $product->is_draft) {
            return $this->errorResponse('Product is not available for purchase.', 422);
        }

        $userId = (int) $request->user()->id;
        $quantity = (int) ($validated['quantity'] ?? 1);
        $color = $validated['selected_color'] ?? null;

        $existing = CartItem::where('user_id', $userId)
            ->where('product_id', $product->id)
            ->where('selected_color', $color)
            ->first();

        $nextQty = ($existing?->quantity ?? 0) + $quantity;
        if ($product->stock_status === 'sold_out' || $product->stock_quantity < $nextQty) {
            return $this->errorResponse("Insufficient stock for {$product->name}. Available: {$product->stock_quantity}.", 422);
        }

        if ($existing) {
            $existing->update(['quantity' => $nextQty]);
            $cartItem = $existing;
        } else {
            $cartItem = CartItem::create([
                'user_id' => $userId,
                'product_id' => $product->id,
                'selected_color' => $color,
                'quantity' => $quantity,
            ]);
        }

        $this->invalidateResourceCache('cart_items');

        return $this->successResponse(
            $cartItem->fresh([
                'product:id,category_id,sku,name,slug,price,discount_percentage,stock_quantity,stock_status',
                'product.category:id,name,slug',
                'product.primaryImage:id,product_id,image_path,is_primary',
            ]),
            'Cart item added successfully',
            201
        );
    }

    /**
     * Update cart item quantity or selected color (strictly owned by current user).
     */
    public function update(UpdateCartItemRequest $request, int|string $id): JsonResponse
    {
        $cartItem = CartItem::with('product')->find($id);

        if (! $cartItem) {
            return $this->errorResponse('Cart item not found.', 404);
        }

        if ((int) $cartItem->user_id !== (int) $request->user()->id) {
            return $this->errorResponse('Forbidden.', 403);
        }

        $validated = $request->validated();

        if (isset($validated['quantity']) && $cartItem->product) {
            $available = (int) $cartItem->product->stock_quantity;
            if ($cartItem->product->stock_status === 'sold_out' || $available < (int) $validated['quantity']) {
                return $this->errorResponse("Insufficient stock for {$cartItem->product->name}. Available: {$available}.", 422);
            }
        }

        $cartItem->update($validated);
        $this->invalidateResourceCache('cart_items');

        return $this->successResponse(
            $cartItem->fresh([
                'product:id,category_id,sku,name,slug,price,discount_percentage,stock_quantity,stock_status',
                'product.category:id,name,slug',
                'product.primaryImage:id,product_id,image_path,is_primary',
            ]),
            'Cart item updated successfully',
            200
        );
    }

    /**
     * Remove an item from the cart in MySQL (strictly owned by current user).
     */
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $cartItem = CartItem::find($id);

        if (! $cartItem) {
            return $this->errorResponse('Cart item not found.', 404);
        }

        if ((int) $cartItem->user_id !== (int) $request->user()->id) {
            return $this->errorResponse('Forbidden.', 403);
        }

        $cartItem->delete();
        $this->invalidateResourceCache('cart_items');

        return $this->messageResponse('Cart item deleted successfully', 200);
    }
}
