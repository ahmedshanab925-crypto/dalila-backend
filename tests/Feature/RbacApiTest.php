<?php

namespace Tests\Feature;

use App\Jobs\DispatchOrderNotificationJob;
use App\Models\Article;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RbacApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_protected_customer_or_admin_endpoints(): void
    {
        $this->postJson('/api/coupons/validate', ['code' => 'DALILA10', 'subtotal' => 500])->assertStatus(401);
        $this->getJson('/api/auth/me')->assertStatus(401);
        $this->getJson('/api/orders')->assertStatus(401);
        $this->getJson('/api/cart-items')->assertStatus(401);
        $this->getJson('/api/wishlists')->assertStatus(401);
        $this->getJson('/api/notifications')->assertStatus(401);
        $this->getJson('/api/admin/dashboard')->assertStatus(401);
        $this->postJson('/api/admin/products', [])->assertStatus(401);
    }

    public function test_customer_receives_403_forbidden_on_all_admin_endpoints_and_other_users_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@dalila.com']);
        $customer = User::factory()->create(['role' => 'customer', 'email' => 'cust1@dalila.com']);
        $otherCustomer = User::factory()->create(['role' => 'customer', 'email' => 'cust2@dalila.com']);

        $category = Category::create(['name' => 'Chiffon', 'slug' => 'chiffon', 'brand' => 'DALILA']);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => '021900',
            'name' => 'RBAC Scarf',
            'slug' => 'rbac-scarf',
            'price' => 350,
            'stock_quantity' => 15,
            'stock_status' => 'available',
        ]);
        $coupon = Coupon::create(['code' => 'RBAC10', 'type' => 'percentage', 'value' => 10, 'is_active' => true]);
        $article = Article::create([
            'author_id' => $admin->id,
            'title' => 'RBAC Guide',
            'slug' => 'rbac-guide',
            'category_tag' => 'Guide',
            'excerpt' => 'Excerpt',
            'content' => 'Content',
        ]);
        $contact = ContactMessage::create([
            'name' => 'Guest',
            'email' => 'guest@example.com',
            'message' => 'Hello',
        ]);
        $otherOrder = Order::create([
            'order_number' => '991122',
            'user_id' => $otherCustomer->id,
            'subtotal' => 350,
            'total_price' => 350,
            'status' => 'processing',
            'payment_status' => 'pending',
        ]);
        $otherCart = CartItem::create(['user_id' => $otherCustomer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $otherWish = Wishlist::create(['user_id' => $otherCustomer->id, 'product_id' => $product->id]);
        $otherNotif = Notification::create([
            'user_id' => $otherCustomer->id,
            'type' => 'system',
            'title' => 'Private',
            'message' => 'Private msg',
        ]);

        // Customer acting as authenticated user
        Sanctum::actingAs($customer);

        // Allowed customer actions
        $this->postJson('/api/coupons/validate', ['code' => 'RBAC10', 'subtotal' => 400])
            ->assertStatus(200)
            ->assertJsonPath('data.discount_amount', 40);

        // Strictly Forbidden (403) on every Admin Dashboard route
        $forbiddenRequests = [
            ['GET', '/api/admin/dashboard'],
            ['GET', '/api/admin/me'],
            ['GET', '/api/admin/profile'],
            ['PUT', '/api/admin/profile', ['name' => 'Hack']],
            ['GET', '/api/admin/categories'],
            ['POST', '/api/admin/categories', ['name' => 'Hack']],
            ['PUT', "/api/admin/categories/{$category->id}", ['name' => 'Hack']],
            ['DELETE', "/api/admin/categories/{$category->id}"],
            ['GET', '/api/admin/products'],
            ['POST', '/api/admin/products', ['name' => 'Hack']],
            ['PUT', "/api/admin/products/{$product->id}", ['name' => 'Hack']],
            ['DELETE', "/api/admin/products/{$product->id}"],
            ['GET', '/api/admin/coupons'],
            ['POST', '/api/admin/coupons', ['code' => 'HACK']],
            ['PUT', "/api/admin/coupons/{$coupon->id}", ['value' => 99]],
            ['DELETE', "/api/admin/coupons/{$coupon->id}"],
            ['GET', '/api/admin/orders'],
            ['PUT', "/api/admin/orders/{$otherOrder->id}", ['status' => 'completed']],
            ['DELETE', "/api/admin/orders/{$otherOrder->id}"],
            ['GET', '/api/admin/customers'],
            ['POST', '/api/admin/customers', ['name' => 'Hack']],
            ['DELETE', "/api/admin/customers/{$otherCustomer->id}"],
            ['GET', '/api/admin/articles'],
            ['POST', '/api/admin/articles', ['title' => 'Hack']],
            ['PUT', "/api/admin/articles/{$article->id}", ['title' => 'Hack']],
            ['DELETE', "/api/admin/articles/{$article->id}"],
            ['GET', '/api/admin/contact-messages'],
            ['PUT', "/api/admin/contact-messages/{$contact->id}", ['is_read' => true]],
            ['DELETE', "/api/admin/contact-messages/{$contact->id}"],
            ['GET', '/api/admin/notifications'],
            ['POST', '/api/admin/notifications', ['title' => 'Hack']],
        ];

        foreach ($forbiddenRequests as $req) {
            $method = $req[0];
            $uri = $req[1];
            $payload = $req[2] ?? [];

            $this->json($method, $uri, $payload)
                ->assertStatus(403)
                ->assertJsonPath('success', false);
        }

        // Cross-customer resource isolation (403)
        $this->getJson("/api/orders/{$otherOrder->id}")->assertStatus(403)->assertJsonPath('success', false);
        $this->getJson("/api/cart-items/{$otherCart->id}")->assertStatus(403)->assertJsonPath('success', false);
        $this->putJson("/api/cart-items/{$otherCart->id}", ['quantity' => 5])->assertStatus(403)->assertJsonPath('success', false);
        $this->deleteJson("/api/cart-items/{$otherCart->id}")->assertStatus(403)->assertJsonPath('success', false);
        $this->getJson("/api/wishlists/{$otherWish->id}")->assertStatus(403)->assertJsonPath('success', false);
        $this->deleteJson("/api/wishlists/{$otherWish->id}")->assertStatus(403)->assertJsonPath('success', false);
        $this->getJson("/api/notifications/{$otherNotif->id}")->assertStatus(403)->assertJsonPath('success', false);
        $this->putJson("/api/notifications/{$otherNotif->id}", ['is_read' => true])->assertStatus(403)->assertJsonPath('success', false);
        $this->deleteJson("/api/notifications/{$otherNotif->id}")->assertStatus(403)->assertJsonPath('success', false);

        // Admin succeeds across admin endpoints
        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/dashboard')->assertStatus(200)->assertJsonPath('success', true);
        $this->getJson('/api/admin/customers')->assertStatus(200)->assertJsonPath('success', true);
        $this->getJson('/api/admin/contact-messages')->assertStatus(200)->assertJsonPath('success', true);
        $this->putJson("/api/admin/orders/{$otherOrder->id}", ['status' => 'shipped'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'shipped');

        // Strict ownership: even admin cannot read or delete another user's personal cart/wishlist items via customer endpoints
        $this->getJson("/api/cart-items/{$otherCart->id}")->assertStatus(403);
        $this->deleteJson("/api/cart-items/{$otherCart->id}")->assertStatus(403);
        $this->deleteJson("/api/wishlists/{$otherWish->id}")->assertStatus(403);
    }

    public function test_rate_limits_stock_protection_and_queued_order_notifications(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'email' => 'rate@dalila.com', 'password' => 'password']);
        $category = Category::create(['name' => 'Silk', 'slug' => 'silk', 'brand' => 'DALILA']);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => '021999',
            'name' => 'Limited Silk',
            'slug' => 'limited-silk',
            'price' => 500,
            'stock_quantity' => 2,
            'stock_status' => 'available',
        ]);

        // Strict 10/min rate limits on auth & contact-messages vs 60/min on standard API
        $this->postJson('/api/auth/login', ['email' => 'rate@dalila.com', 'password' => 'password'])
            ->assertStatus(200)
            ->assertHeader('X-RateLimit-Limit', '10');

        $this->postJson('/api/contact-messages', [
            'name' => 'Visitor',
            'email' => 'visitor@example.com',
            'message' => 'Hello',
        ])->assertStatus(201)->assertHeader('X-RateLimit-Limit', '10');

        $this->getJson('/api/products')
            ->assertStatus(200)
            ->assertHeader('X-RateLimit-Limit', '60');

        // Stock guard prevents overselling (422)
        Sanctum::actingAs($customer);
        $this->postJson('/api/orders', [
            'shipping_address' => 'Cairo',
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
        ])->assertStatus(422);

        // Order placement dispatches ShouldQueue notification job
        Queue::fake();
        $this->postJson('/api/orders', [
            'shipping_address' => 'Cairo',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(201);

        Queue::assertPushed(DispatchOrderNotificationJob::class);
        $this->assertTrue(is_subclass_of(DispatchOrderNotificationJob::class, ShouldQueue::class));
    }
}
