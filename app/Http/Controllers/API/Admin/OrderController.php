<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\API\BaseApiController;
use App\Models\Order;
use App\Services\OrderPlacementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends BaseApiController
{
    public function __construct(private readonly OrderPlacementService $orderService) {}

    public function index(Request $request): JsonResponse
    {
        $suffix = 'admin_index:'.md5(json_encode($request->query()));

        $orders = $this->rememberResource('orders', $suffix, function () use ($request) {
            $query = Order::with([
                'user:id,name,email,phone,city',
                'coupon:id,code,type,value',
                'items.product:id,category_id,sku,name,slug',
                'items.product.primaryImage:id,product_id,image_path,is_primary',
            ]);

            if ($request->filled('user_id')) {
                $query->where('user_id', $request->integer('user_id'));
            }

            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            if ($request->filled('payment_status')) {
                $query->where('payment_status', $request->input('payment_status'));
            }

            if ($request->filled('search')) {
                $query->where('order_number', 'like', '%'.$request->input('search').'%');
            }

            $perPage = min(max($request->integer('per_page', 15), 1), 100);

            return $query->latest()->paginate($perPage);
        }, 10);

        return $this->successResponse($orders, 'Orders retrieved successfully', 200);
    }

    public function show(int|string $id): JsonResponse
    {
        $order = $this->rememberResource('orders', "admin_show:{$id}", function () use ($id) {
            return Order::with([
                'user:id,name,email,phone,city,address',
                'coupon:id,code,type,value',
                'items.product:id,category_id,sku,name,slug',
                'items.product.primaryImage:id,product_id,image_path,is_primary',
            ])->find($id);
        }, 10);

        if (! $order) {
            return $this->errorResponse('Order not found.', 404);
        }

        return $this->successResponse($order, 'Order retrieved successfully', 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'coupon_id' => ['nullable', 'exists:coupons,id'],
            'coupon_code' => ['nullable', 'string'],
            'shipping_cost' => ['sometimes', 'numeric', 'min:0'],
            'payment_method' => ['sometimes', 'string', 'max:50'],
            'payment_status' => ['sometimes', Rule::in(['pending', 'paid', 'failed'])],
            'shipping_address' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.selected_color' => ['nullable', 'string', 'max:30'],
        ]);

        $order = $this->orderService->placeOrder([
            'user_id' => (int) $validated['user_id'],
            'coupon_id' => $validated['coupon_id'] ?? null,
            'coupon_code' => $validated['coupon_code'] ?? null,
            'shipping_cost' => $validated['shipping_cost'] ?? 0,
            'payment_method' => $validated['payment_method'] ?? 'cash_on_delivery',
            'payment_status' => $validated['payment_status'] ?? 'pending',
            'shipping_address' => $validated['shipping_address'] ?? null,
        ], $validated['items']);

        $this->invalidateResourceCache('orders', 'products', 'categories', 'coupons', 'notifications', 'cart_items', 'dashboard');

        return $this->successResponse(
            $order->load([
                'user:id,name,email,phone',
                'coupon:id,code,type,value',
                'items.product:id,category_id,sku,name,slug',
                'items.product.primaryImage:id,product_id,image_path,is_primary',
            ]),
            'Order created successfully',
            201
        );
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $order = Order::find($id);

        if (! $order) {
            return $this->errorResponse('Order not found.', 404);
        }

        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(['processing', 'shipped', 'completed', 'cancelled'])],
            'payment_method' => ['sometimes', 'string', 'max:50'],
            'payment_status' => ['sometimes', Rule::in(['pending', 'paid', 'failed'])],
            'shipping_cost' => ['sometimes', 'numeric', 'min:0'],
            'shipping_address' => ['nullable', 'string'],
        ]);

        $order = $this->orderService->updateOrder($order, $validated);

        $this->invalidateResourceCache('orders', 'notifications', 'dashboard', 'products', 'categories', 'cart_items', 'wishlists');

        return $this->successResponse(
            $order->fresh([
                'user:id,name,email,phone',
                'coupon:id,code,type,value',
                'items.product:id,category_id,sku,name,slug',
                'items.product.primaryImage:id,product_id,image_path,is_primary',
            ]),
            'Order updated successfully',
            200
        );
    }

    public function destroy(int|string $id): JsonResponse
    {
        $order = Order::find($id);

        if (! $order) {
            return $this->errorResponse('Order not found.', 404);
        }

        $order->delete();
        $this->invalidateResourceCache('orders', 'notifications', 'dashboard');

        return $this->messageResponse('Order deleted successfully', 200);
    }
}
