<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\API\StoreOrderRequest;
use App\Models\Order;
use App\Services\OrderPlacementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends BaseApiController
{
    public function __construct(private readonly OrderPlacementService $orderService) {}

    /**
     * List the authenticated customer's orders (cached, eager loaded).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $suffix = "store_index:user:{$user->id}:".md5(json_encode($request->query()));

        $orders = $this->rememberResource('orders', $suffix, function () use ($request, $user) {
            $query = Order::with([
                'coupon:id,code,type,value',
                'items.product:id,category_id,sku,name,slug',
                'items.product.primaryImage:id,product_id,image_path,is_primary',
            ])->where('user_id', $user->id);

            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            $perPage = min(max($request->integer('per_page', 15), 1), 100);

            return $query->latest()->paginate($perPage);
        }, 10);

        return $this->successResponse($orders, 'Orders retrieved successfully', 200);
    }

    /**
     * Show a single order strictly owned by the authenticated customer (cached).
     */
    public function show(Request $request, int|string $id): JsonResponse
    {
        $order = $this->rememberResource('orders', "store_show:{$id}", function () use ($id) {
            return Order::with([
                'coupon:id,code,type,value',
                'items.product:id,category_id,sku,name,slug',
                'items.product.primaryImage:id,product_id,image_path,is_primary',
            ])->find($id);
        }, 10);

        if (! $order) {
            return $this->errorResponse('Order not found.', 404);
        }

        if ((int) data_get($order, 'user_id') !== (int) $request->user()->id) {
            return $this->errorResponse('Forbidden. You do not own this order.', 403);
        }

        return $this->successResponse($order, 'Order retrieved successfully', 200);
    }

    /**
     * Storefront checkout: place an order with strictly server-side pricing/totals and clear user's cart.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $order = $this->orderService->placeOrder([
            'user_id' => (int) $request->user()->id,
            'coupon_id' => $validated['coupon_id'] ?? null,
            'coupon_code' => $validated['coupon_code'] ?? null,
            'enforce_server_shipping' => true,
            'payment_method' => $validated['payment_method'] ?? 'cash_on_delivery',
            'shipping_address' => $validated['shipping_address'],
            'clear_cart' => true,
        ], $validated['items']);

        $this->invalidateResourceCache('orders', 'products', 'categories', 'coupons', 'notifications', 'cart_items', 'dashboard');

        return $this->successResponse(
            $order->load([
                'coupon:id,code,type,value',
                'items.product:id,category_id,sku,name,slug',
                'items.product.primaryImage:id,product_id,image_path,is_primary',
            ]),
            'Order placed successfully',
            201
        );
    }
}
