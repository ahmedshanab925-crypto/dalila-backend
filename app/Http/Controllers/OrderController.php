<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderPlacementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderPlacementService $orderService) {}

    public function index(): View
    {
        $orders = Order::with(['user:id,name,email', 'coupon:id,code,type,value'])
            ->withCount('items')
            ->latest()
            ->paginate(15);

        return view('admin.orders.index', compact('orders'));
    }

    public function create(): View
    {
        $customers = User::where('role', 'customer')->select(['id', 'name', 'email'])->orderBy('name')->get();
        $products = Product::where('stock_status', 'available')->select(['id', 'name', 'price'])->orderBy('name')->get();
        $coupons = Coupon::where('is_active', true)->select(['id', 'code'])->orderBy('code')->get();

        return view('admin.orders.create', compact('customers', 'products', 'coupons'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'selected_color' => ['nullable', 'string', 'max:30'],
            'coupon_id' => ['nullable', 'exists:coupons,id'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', Rule::in(['cash_on_delivery', 'card', 'instapay'])],
            'payment_status' => ['required', Rule::in(['pending', 'paid', 'failed'])],
            'status' => ['required', Rule::in(['processing', 'shipped', 'completed', 'cancelled'])],
            'shipping_address' => ['required', 'string'],
        ]);

        $order = $this->orderService->placeOrder([
            'user_id' => (int) $validated['user_id'],
            'coupon_id' => $validated['coupon_id'] ?? null,
            'shipping_cost' => $validated['shipping_cost'] ?? 0,
            'payment_method' => $validated['payment_method'],
            'payment_status' => $validated['payment_status'],
            'status' => $validated['status'],
            'shipping_address' => $validated['shipping_address'],
        ], [[
            'product_id' => $validated['product_id'],
            'quantity' => $validated['quantity'],
            'selected_color' => $validated['selected_color'] ?? null,
        ]]);

        $this->invalidateResourceCache('orders', 'products', 'categories', 'coupons', 'notifications', 'cart_items', 'dashboard');

        return redirect()->route('admin.orders.show', $order->id)->with('success', 'Order created successfully.');
    }

    public function show(int|string $id): View
    {
        $order = Order::with(['user:id,name,email', 'coupon:id,code,type,value', 'items.product.primaryImage'])->findOrFail($id);

        return view('admin.orders.show', compact('order'));
    }

    public function edit(int|string $id): View
    {
        $order = Order::with(['user:id,name,email', 'coupon:id,code,type,value', 'items'])->findOrFail($id);

        return view('admin.orders.edit', compact('order'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['processing', 'shipped', 'completed', 'cancelled'])],
            'payment_method' => ['sometimes', Rule::in(['cash_on_delivery', 'card', 'instapay'])],
            'payment_status' => ['required', Rule::in(['pending', 'paid', 'failed'])],
            'shipping_cost' => ['sometimes', 'numeric', 'min:0'],
            'shipping_address' => ['nullable', 'string'],
        ]);

        $this->orderService->updateOrder($order, $validated);

        $this->invalidateResourceCache('orders', 'notifications', 'dashboard', 'products', 'categories', 'cart_items', 'wishlists');

        return redirect()->route('admin.orders.show', $order->id)->with('success', 'Order updated successfully.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $order = Order::findOrFail($id);
        $order->delete();
        $this->invalidateResourceCache('orders', 'notifications', 'dashboard');

        return redirect()->route('admin.orders.index')->with('success', 'Order deleted successfully.');
    }
}
