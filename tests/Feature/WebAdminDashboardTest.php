<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class WebAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_admin_routes_require_admin_and_render_all_resource_views(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertStatus(200)->assertSee('DALILA Admin Login');

        $customer = User::factory()->create(['role' => 'customer', 'password' => 'password']);
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@dalila.com', 'password' => 'password']);

        $this->actingAs($customer)->get('/admin/dashboard')->assertStatus(403);

        $this->post('/admin/login', [
            'email' => 'admin@dalila.com',
            'password' => 'password',
        ])->assertRedirect('/admin/dashboard');

        $category = Category::create(['name' => 'Chiffon', 'slug' => 'chiffon', 'brand' => 'DALILA']);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => '021777',
            'name' => 'Test Hijab',
            'slug' => 'test-hijab',
            'price' => 300,
            'stock_quantity' => 10,
            'stock_status' => 'available',
        ]);
        $coupon = Coupon::create(['code' => 'WEB10', 'type' => 'percentage', 'value' => 10, 'is_active' => true]);
        $order = Order::create([
            'order_number' => '888111',
            'user_id' => $customer->id,
            'subtotal' => 300,
            'total_price' => 300,
            'status' => 'processing',
            'payment_status' => 'pending',
        ]);
        $notif = Notification::create([
            'user_id' => $admin->id,
            'type' => 'system',
            'title' => 'Hello',
            'message' => 'Test msg',
        ]);
        $msg = ContactMessage::create([
            'name' => 'Sara',
            'email' => 'sara@example.com',
            'message' => 'Hi there',
        ]);

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertSee('DALILA')
            ->assertSee($admin->name)
            ->assertSee('Admin')
            ->assertSee('Best seller')
            ->assertSee('Quick Action')
            ->assertSee('Latest Orders')
            ->assertSee('Add New Scarves')
            ->assertSee('Create Discount Coupon');

        // Test GET index/create/show/edit pages render cleanly
        foreach ([
            '/admin/dashboard',
            '/admin/profile',
            '/admin/categories',
            '/admin/categories/create',
            "/admin/categories/{$category->id}",
            "/admin/categories/{$category->id}/edit",
            '/admin/products',
            '/admin/products/create',
            "/admin/products/{$product->id}",
            "/admin/products/{$product->id}/edit",
            '/admin/orders',
            '/admin/orders/create',
            "/admin/orders/{$order->id}",
            "/admin/orders/{$order->id}/edit",
            '/admin/customers',
            '/admin/customers/create',
            "/admin/customers/{$customer->id}",
            "/admin/customers/{$customer->id}/edit",
            '/admin/coupons',
            '/admin/coupons/create',
            "/admin/coupons/{$coupon->id}",
            "/admin/coupons/{$coupon->id}/edit",
            '/admin/notifications',
            '/admin/notifications/create',
            "/admin/notifications/{$notif->id}",
            "/admin/notifications/{$notif->id}/edit",
            '/admin/articles',
            '/admin/articles/create',
            '/admin/contact-messages',
            '/admin/contact-messages/create',
            "/admin/contact-messages/{$msg->id}",
            "/admin/contact-messages/{$msg->id}/edit",
        ] as $uri) {
            $this->actingAs($admin)->get($uri)->assertStatus(200);
        }

        // Test Web store, update, destroy with image upload & cleanup
        $img = UploadedFile::fake()->image('web-cat.jpg');
        $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Web Pleated',
            'subtitle' => 'Crisp',
            'image' => $img,
            'is_visible' => '1',
        ])->assertRedirect('/admin/categories');

        $created = Category::where('name', 'Web Pleated')->firstOrFail();
        $this->assertFileExists(public_path($created->image));

        $this->actingAs($admin)->put("/admin/categories/{$created->id}", [
            'name' => 'Web Pleated Updated',
        ])->assertRedirect('/admin/categories');

        $imagePath = $created->fresh()->image;
        $this->actingAs($admin)->delete("/admin/categories/{$created->id}")->assertRedirect('/admin/categories');
        $this->assertFileDoesNotExist(public_path($imagePath));
    }

    public function test_admin_user_role_management_self_guard_and_global_search(): void
    {
        $admin = User::factory()->create(['name' => 'Asmaa Admin', 'role' => 'admin', 'email' => 'admin.guard@dalila.com']);
        $customer = User::factory()->create(['name' => 'Salma Customer', 'role' => 'customer', 'email' => 'salma.guard@dalila.com']);

        $category = Category::create(['name' => 'Silk Chiffon', 'slug' => 'silk-chiffon', 'brand' => 'DALILA']);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => '029991',
            'name' => 'Emerald Luxury Hijab',
            'slug' => 'emerald-luxury-hijab',
            'price' => 450,
            'stock_quantity' => 15,
            'stock_status' => 'available',
        ]);
        Order::create([
            'order_number' => '777444',
            'user_id' => $customer->id,
            'subtotal' => 450,
            'total_price' => 450,
            'status' => 'processing',
            'payment_status' => 'pending',
        ]);

        // Promote customer -> admin, then demote back -> customer
        $this->actingAs($admin)
            ->patch("/admin/customers/{$customer->id}/role", ['role' => 'admin'])
            ->assertRedirect();
        $this->assertSame('admin', $customer->fresh()->role);

        $this->actingAs($admin)
            ->patch("/admin/customers/{$customer->id}/role", ['role' => 'customer'])
            ->assertRedirect();
        $this->assertSame('customer', $customer->fresh()->role);

        // Toggle customer active status
        $this->actingAs($admin)
            ->patch("/admin/customers/{$customer->id}/status")
            ->assertRedirect();
        $this->assertFalse((bool) $customer->fresh()->is_active);

        // Safety guard: logged-in admin cannot demote, deactivate, or delete own account
        $this->actingAs($admin)
            ->patch("/admin/customers/{$admin->id}/role", ['role' => 'customer'])
            ->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role);

        $this->actingAs($admin)
            ->put("/admin/customers/{$admin->id}", [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'customer',
                'is_active' => '1',
            ])
            ->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role);

        $this->actingAs($admin)
            ->delete("/admin/customers/{$admin->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Global search (HTML unified page & JSON live dropdown)
        $this->actingAs($admin)
            ->get('/admin/search?q=Emerald')
            ->assertStatus(200)
            ->assertSee($product->name);

        $this->actingAs($admin)
            ->getJson('/admin/search?q=Salma')
            ->assertStatus(200)
            ->assertJsonPath('results.customers.0.title', 'Salma Customer');

        $this->actingAs($admin)
            ->getJson('/admin/search?q=777444')
            ->assertStatus(200)
            ->assertJsonPath('results.orders.0.title', 'Order #777444');

        // Guard: web category deletion blocked when linked products exist
        $this->actingAs($admin)
            ->delete("/admin/categories/{$category->id}")
            ->assertRedirect('/admin/categories')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Web order cancellation restores product stock and sales count
        $orderToCancel = Order::create([
            'order_number' => '888555',
            'user_id' => $customer->id,
            'subtotal' => 450,
            'total_price' => 535,
            'status' => 'processing',
            'payment_status' => 'pending',
        ]);
        $orderToCancel->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 450,
            'quantity' => 3,
            'total_price' => 1350,
        ]);
        $product->update(['stock_quantity' => 0, 'stock_status' => 'sold_out', 'sales_count' => 3]);

        $this->actingAs($admin)
            ->put("/admin/orders/{$orderToCancel->id}", [
                'status' => 'cancelled',
                'payment_status' => 'failed',
            ])
            ->assertRedirect("/admin/orders/{$orderToCancel->id}")
            ->assertSessionHas('success');

        $this->assertEquals(3, $product->fresh()->stock_quantity);
        $this->assertSame('available', $product->fresh()->stock_status);
        $this->assertEquals(0, $product->fresh()->sales_count);

        // Dynamic admin header updates immediately on profile update & account switch
        $this->actingAs($admin)
            ->put('/admin/profile', [
                'name' => 'Nourhan Director',
                'email' => $admin->email,
                'job_role' => 'Creative Director',
            ])
            ->assertRedirect('/admin/profile');

        $this->actingAs($admin->fresh())
            ->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertSee('Nourhan Director')
            ->assertSee('Creative Director')
            ->assertDontSee('Branch Manager');

        $secondAdmin = User::factory()->create([
            'name' => 'Mariam Lead',
            'role' => 'admin',
            'job_role' => null,
            'avatar' => null,
            'email' => 'mariam.admin@dalila.com',
        ]);

        $this->actingAs($secondAdmin)
            ->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertSee('Mariam Lead')
            ->assertSee('Admin')
            ->assertDontSee('Nourhan Director');
    }

    public function test_dashboard_and_api_work_on_file_cache_across_repeated_requests(): void
    {
        config(['cache.default' => 'file']);
        Cache::setDefaultDriver('file');
        Cache::flush();

        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin2@dalila.com']);
        $category = Category::create(['name' => 'Chiffon', 'slug' => 'chiffon-file', 'brand' => 'DALILA']);
        Product::create([
            'category_id' => $category->id,
            'sku' => '021888',
            'name' => 'File Cache Scarf',
            'slug' => 'file-cache-scarf',
            'price' => 390,
            'stock_quantity' => 12,
            'stock_status' => 'available',
        ]);

        // Hit twice (cache miss + cache hit) on real file cache with serializable_classes=false
        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200)->assertSee('File Cache Scarf');
        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200)->assertSee('File Cache Scarf');

        $this->getJson('/api/products')->assertStatus(200)->assertJsonPath('success', true);
        $this->getJson('/api/products')->assertStatus(200)->assertJsonPath('success', true);

        Cache::flush();
    }
}
