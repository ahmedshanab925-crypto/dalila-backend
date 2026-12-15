<?php

use App\Http\Controllers\API\Admin\AdminAuthController;
use App\Http\Controllers\API\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\API\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\API\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\API\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\API\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\API\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\API\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\API\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\API\Admin\ProductController as AdminProductController;
use App\Http\Controllers\API\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\API\ArticleController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CartItemController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\ContactMessageController;
use App\Http\Controllers\API\CouponController;
use App\Http\Controllers\API\NotificationController;
use App\Http\Controllers\API\OrderController;
use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\API\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Strict Brute-Force & Spam Rate-Limited Public Endpoints (10 req/min)
|--------------------------------------------------------------------------
*/
Route::middleware('throttle:auth')->group(function (): void {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
    Route::get('/auth/google/redirect', [AuthController::class, 'googleRedirect']);
    Route::get('/auth/google/callback', [AuthController::class, 'googleCallback']);
    Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.api.login');
});

Route::middleware('throttle:contact')->post('/contact-messages', [ContactMessageController::class, 'store']);

/*
|--------------------------------------------------------------------------
| Standard Rate-Limited Storefront & Admin APIs (60 req/min)
|--------------------------------------------------------------------------
*/
Route::middleware('throttle:api')->group(function (): void {
    // Public Storefront Browse (GET only)
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{category}', [CategoryController::class, 'show']);

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show']);

    Route::get('/articles', [ArticleController::class, 'index']);
    Route::get('/articles/{article}', [ArticleController::class, 'show']);

    // Authenticated Customer Routes (auth:sanctum)
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/user', [AuthController::class, 'me']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::match(['put', 'patch'], '/auth/profile', [AuthController::class, 'updateProfile']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::post('/coupons/validate', [CouponController::class, 'validateCode'])->middleware('throttle:coupon');
        Route::apiResource('orders', OrderController::class)->only(['index', 'show', 'store']);
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
        Route::apiResource('notifications', NotificationController::class)->only(['index', 'show', 'update', 'destroy']);
        Route::apiResource('cart-items', CartItemController::class);
        Route::apiResource('wishlists', WishlistController::class);
    });

    // Admin Dashboard APIs (/api/admin/* — auth:sanctum + admin)
    Route::prefix('admin')
        ->name('admin.api.')
        ->middleware(['auth:sanctum', 'admin'])
        ->group(function (): void {
            Route::get('/me', [AdminAuthController::class, 'me'])->name('me');
            Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
            Route::get('/profile', [AdminProfileController::class, 'show'])->name('profile.show');
            Route::match(['put', 'patch'], '/profile', [AdminProfileController::class, 'update'])->name('profile.update');

            Route::apiResource('categories', AdminCategoryController::class);
            Route::apiResource('products', AdminProductController::class);
            Route::apiResource('orders', AdminOrderController::class);
            Route::apiResource('customers', AdminCustomerController::class);
            Route::apiResource('coupons', AdminCouponController::class);
            Route::post('/notifications/mark-all-read', [AdminNotificationController::class, 'markAllAsRead'])->name('notifications.markAllAsRead');
            Route::apiResource('notifications', AdminNotificationController::class);
            Route::apiResource('articles', AdminArticleController::class);
            Route::apiResource('contact-messages', AdminContactMessageController::class)->only(['index', 'show', 'update', 'destroy']);
        });
});
