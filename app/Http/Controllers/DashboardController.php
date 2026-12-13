<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $kpis = $this->rememberResource('dashboard', 'web_kpi_totals', function () {
            $statusCounts = Order::selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status');

            $ordersByStatus = [
                'processing' => (int) ($statusCounts['processing'] ?? 0),
                'shipped' => (int) ($statusCounts['shipped'] ?? 0),
                'completed' => (int) ($statusCounts['completed'] ?? 0),
                'cancelled' => (int) ($statusCounts['cancelled'] ?? 0),
            ];

            $revenue = (float) Order::where('status', '!=', 'cancelled')
                ->where('payment_status', 'paid')
                ->sum('total_price');

            $lowStockCount = Product::where(function ($query) {
                $query->where('stock_quantity', '<=', 10)
                    ->orWhere('stock_status', 'sold_out');
            })->count();

            return [
                'totals' => [
                    'revenue' => round($revenue, 2),
                    'orders_count' => array_sum($ordersByStatus),
                    'customers_count' => User::where('role', 'customer')->count(),
                    'products_count' => Product::count(),
                    'low_stock_count' => $lowStockCount,
                    'categories_count' => Category::count(),
                    'active_coupons_count' => Coupon::where('is_active', true)->count(),
                    'unread_notifications_count' => Notification::where('is_read', false)->count(),
                    'unread_messages_count' => ContactMessage::where('is_read', false)->count(),
                ],
                'orders_by_status' => $ordersByStatus,
            ];
        }, 10);

        $latest_products = Product::select(['id', 'category_id', 'sku', 'name', 'price', 'stock_quantity', 'stock_status'])
            ->with(['category:id,name', 'primaryImage:id,product_id,image_path,is_primary'])
            ->latest()
            ->limit(4)
            ->get();

        $top_selling_products = Product::select(['id', 'category_id', 'sku', 'name', 'price', 'sales_count'])
            ->with(['category:id,name', 'primaryImage:id,product_id,image_path,is_primary'])
            ->orderByDesc('sales_count')
            ->limit(4)
            ->get();

        $recent_orders = Order::select(['id', 'user_id', 'order_number', 'status', 'total_price', 'created_at'])
            ->with('user:id,name,email')
            ->withCount('items')
            ->latest()
            ->limit(4)
            ->get();

        return view('admin.dashboard', [
            'totals' => $kpis['totals'],
            'orders_by_status' => $kpis['orders_by_status'],
            'latest_products' => $latest_products,
            'top_selling_products' => $top_selling_products,
            'recent_orders' => $recent_orders,
        ]);
    }
}
