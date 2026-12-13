<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $q = trim((string) ($request->query('q') ?? $request->query('search', '')));
        $limit = $request->expectsJson() ? 5 : 15;

        if ($q === '') {
            if ($request->expectsJson()) {
                return response()->json([
                    'query' => '',
                    'total' => 0,
                    'results' => [
                        'products' => [],
                        'orders' => [],
                        'customers' => [],
                        'categories' => [],
                    ],
                ]);
            }

            return view('admin.search.index', [
                'query' => '',
                'products' => collect(),
                'orders' => collect(),
                'customers' => collect(),
                'categories' => collect(),
                'total' => 0,
            ]);
        }

        $products = Product::with(['category:id,name', 'primaryImage:id,product_id,image_path,is_primary'])
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            })
            ->latest()
            ->limit($limit)
            ->get();

        $orders = Order::with('user:id,name,email')
            ->withCount('items')
            ->where(function ($query) use ($q) {
                $query->where('order_number', 'like', "%{$q}%")
                    ->orWhere('shipping_address', 'like', "%{$q}%")
                    ->orWhere('status', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%");
                    });
            })
            ->latest()
            ->limit($limit)
            ->get();

        $customers = User::withCount('orders')
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('city', 'like', "%{$q}%");
            })
            ->latest()
            ->limit($limit)
            ->get();

        $categories = Category::withCount('products')
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('subtitle', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            })
            ->latest()
            ->limit($limit)
            ->get();

        $total = $products->count() + $orders->count() + $customers->count() + $categories->count();

        if ($request->expectsJson()) {
            return response()->json([
                'query' => $q,
                'total' => $total,
                'results' => [
                    'products' => $products->map(fn (Product $p) => [
                        'id' => $p->id,
                        'title' => $p->name,
                        'subtitle' => trim(($p->category?->name ?? 'Scarf')." • SKU {$p->sku}"),
                        'meta' => number_format((float) $p->price, 0).' EGP',
                        'thumb' => $p->primaryImage?->image_url,
                        'url' => route('admin.products.show', $p->id),
                    ])->values(),
                    'orders' => $orders->map(fn (Order $o) => [
                        'id' => $o->id,
                        'title' => "Order #{$o->order_number}",
                        'subtitle' => ($o->user?->name ?? 'Guest').' • '.ucfirst($o->status),
                        'meta' => number_format((float) $o->total_price, 0).' EGP',
                        'thumb' => null,
                        'url' => route('admin.orders.show', $o->id),
                    ])->values(),
                    'customers' => $customers->map(fn (User $u) => [
                        'id' => $u->id,
                        'title' => $u->name,
                        'subtitle' => "{$u->email} • ".ucfirst($u->role),
                        'meta' => $u->orders_count.' orders',
                        'thumb' => $u->avatar_url,
                        'url' => route('admin.customers.show', $u->id),
                    ])->values(),
                    'categories' => $categories->map(fn (Category $c) => [
                        'id' => $c->id,
                        'title' => $c->name,
                        'subtitle' => $c->subtitle ?? $c->slug,
                        'meta' => $c->products_count.' items',
                        'thumb' => $c->image_url,
                        'url' => route('admin.categories.show', $c->id),
                    ])->values(),
                ],
            ]);
        }

        return view('admin.search.index', [
            'query' => $q,
            'products' => $products,
            'orders' => $orders,
            'customers' => $customers,
            'categories' => $categories,
            'total' => $total,
        ]);
    }
}
