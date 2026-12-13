<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\API\BaseApiController;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends BaseApiController
{
    /**
     * Return cached dashboard KPIs, status breakdowns, top sellers, and recent orders.
     */
    public function index(): JsonResponse
    {
        $data = $this->rememberResource('dashboard', 'summary', function () {
            $ordersByStatus = [
                'processing' => Order::where('status', 'processing')->count(),
                'shipped' => Order::where('status', 'shipped')->count(),
                'completed' => Order::where('status', 'completed')->count(),
                'cancelled' => Order::where('status', 'cancelled')->count(),
            ];

            $revenue = (float) Order::where('status', '!=', 'cancelled')
                ->where('payment_status', 'paid')
                ->sum('total_price');

            $topSellingProducts = Product::with(['category', 'primaryImage'])
                ->orderByDesc('sales_count')
                ->limit(5)
                ->get();

            $lowStockProducts = Product::with(['category', 'primaryImage'])
                ->where(function ($query) {
                    $query->where('stock_quantity', '<=', 10)
                        ->orWhere('stock_status', 'sold_out');
                })
                ->orderBy('stock_quantity')
                ->limit(10)
                ->get();

            $recentOrders = Order::with(['user:id,name,email,city', 'items'])
                ->latest()
                ->limit(5)
                ->get();

            return [
                'totals' => [
                    'revenue' => round($revenue, 2),
                    'orders_count' => array_sum($ordersByStatus),
                    'customers_count' => User::where('role', 'customer')->count(),
                    'products_count' => Product::count(),
                    'categories_count' => Category::count(),
                    'active_coupons_count' => Coupon::where('is_active', true)->count(),
                    'unread_notifications_count' => Notification::where('is_read', false)->count(),
                    'unread_messages_count' => ContactMessage::where('is_read', false)->count(),
                ],
                'orders_by_status' => $ordersByStatus,
                'top_selling_products' => $topSellingProducts,
                'low_stock_products' => $lowStockProducts,
                'recent_orders' => $recentOrders,
            ];
        }, 10);

        return $this->successResponse($data, 'Dashboard summary retrieved successfully', 200);
    }
}
