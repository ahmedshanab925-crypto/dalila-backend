<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StoreAndAdminResourcesApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@dalila.com']);
        $this->customer = User::factory()->create(['role' => 'customer', 'email' => 'buyer@dalila.com']);

        $category = Category::create(['name' => 'Cotton', 'slug' => 'cotton', 'brand' => 'DALILA']);
        $this->product = Product::create([
            'category_id' => $category->id,
            'sku' => '021500',
            'name' => 'Nile Modal Scarf',
            'slug' => 'nile-modal-scarf',
            'price' => 300.00,
            'discount_percentage' => 0,
            'stock_quantity' => 20,
            'stock_status' => 'available',
        ]);
    }

    public function test_coupons_crud_validation_404_and_cache(): void
    {
        Sanctum::actingAs($this->admin);
        Cache::flush();

        $this->postJson('/api/admin/coupons', [
            'code' => 'BAD150',
            'type' => 'percentage',
            'value' => 150,
        ])->assertStatus(422);

        $store = $this->postJson('/api/admin/coupons', [
            'code' => 'DALILA15',
            'type' => 'percentage',
            'value' => 15,
            'min_order_amount' => 200,
            'is_active' => true,
        ]);
        $store->assertStatus(201)->assertJsonPath('data.code', 'DALILA15');
        $id = $store->json('data.id');

        // Storefront validate endpoint
        $this->postJson('/api/coupons/validate', ['code' => 'DALILA15', 'subtotal' => 400])
            ->assertStatus(200)
            ->assertJsonPath('data.discount_amount', 60);

        $this->getJson('/api/admin/coupons')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->getJson("/api/admin/coupons/{$id}")->assertStatus(200);

        $this->putJson("/api/admin/coupons/{$id}", ['code' => 'DALILA15', 'value' => 20])->assertStatus(200);
        $this->getJson("/api/admin/coupons/{$id}")->assertJsonPath('data.value', '20.00');

        $this->deleteJson("/api/admin/coupons/{$id}")->assertStatus(200)->assertJsonMissingPath('data');
        $this->getJson("/api/admin/coupons/{$id}")->assertStatus(404)->assertJsonPath('success', false);
        $this->putJson("/api/admin/coupons/{$id}", ['value' => 10])->assertStatus(404);
        $this->deleteJson("/api/admin/coupons/{$id}")->assertStatus(404);
    }

    public function test_orders_and_notifications_crud_404_and_cache(): void
    {
        Sanctum::actingAs($this->customer);
        Cache::flush();

        // Storefront checkout validation error
        $this->postJson('/api/orders', ['items' => []])->assertStatus(422);

        // Customer places order via Storefront API -> server enforces 85.00 shipping cost
        $orderRes = $this->postJson('/api/orders', [
            'shipping_cost' => 0,
            'shipping_address' => 'Hay Elgam3a, Mansoura',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 2, 'selected_color' => '#1E564E'],
            ],
        ]);
        $orderRes->assertStatus(201)
            ->assertJsonPath('data.subtotal', '600.00')
            ->assertJsonPath('data.shipping_cost', '85.00')
            ->assertJsonPath('data.total_price', '685.00');

        $orderId = $orderRes->json('data.id');
        $this->assertEquals(18, $this->product->fresh()->stock_quantity);
        $this->assertEquals(2, $this->product->fresh()->sales_count);

        // Customer sees own order and confirmation notification
        $this->getJson('/api/orders')->assertStatus(200)->assertJsonPath('data.total', 1);
        $this->getJson("/api/orders/{$orderId}")->assertStatus(200);
        $this->getJson('/api/notifications')->assertStatus(200)->assertJsonCount(1, 'data');

        // Place another order draining remaining 18 units so product becomes sold_out
        $drainRes = $this->postJson('/api/orders', [
            'shipping_address' => 'Hay Elgam3a, Mansoura',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 18, 'selected_color' => '#1E564E'],
            ],
        ])->assertStatus(201);
        $drainOrderId = $drainRes->json('data.id');
        $this->assertEquals(0, $this->product->fresh()->stock_quantity);
        $this->assertSame('sold_out', $this->product->fresh()->stock_status);
        $this->assertEquals(20, $this->product->fresh()->sales_count);

        // Admin updates order status via Admin API -> creates shipped notification
        Sanctum::actingAs($this->admin);
        $this->getJson('/api/admin/orders')->assertStatus(200)->assertJsonPath('data.total', 2);
        $this->putJson("/api/admin/orders/{$orderId}", ['status' => 'shipped', 'payment_status' => 'paid'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'shipped');

        $this->assertDatabaseHas('notifications', [
            'order_id' => $orderId,
            'type' => 'shipped',
        ]);

        // Cancelling the drained order restores stock_quantity, stock_status -> available, and decrements sales_count
        $this->putJson("/api/admin/orders/{$drainOrderId}", ['status' => 'cancelled'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled');

        $restoredProduct = $this->product->fresh();
        $this->assertEquals(18, $restoredProduct->stock_quantity);
        $this->assertSame('available', $restoredProduct->stock_status);
        $this->assertEquals(2, $restoredProduct->sales_count);

        // Idempotency: updating an already-cancelled order does NOT double-restore stock
        $this->putJson("/api/admin/orders/{$drainOrderId}", ['status' => 'cancelled', 'payment_status' => 'failed'])
            ->assertStatus(200);
        $this->assertEquals(18, $this->product->fresh()->stock_quantity);
        $this->assertEquals(2, $this->product->fresh()->sales_count);

        // Admin Notification CRUD + markAllAsRead
        $notifStore = $this->postJson('/api/admin/notifications', [
            'user_id' => $this->admin->id,
            'type' => 'system',
            'title' => 'System Check',
            'message' => 'All systems green.',
        ]);
        $notifStore->assertStatus(201);
        $notifId = $notifStore->json('data.id');

        $this->getJson("/api/admin/notifications/{$notifId}")->assertStatus(200);
        $this->putJson("/api/admin/notifications/{$notifId}", ['is_read' => true])->assertStatus(200);
        $this->postJson('/api/admin/notifications/mark-all-read')->assertStatus(200);
        $this->deleteJson("/api/admin/notifications/{$notifId}")->assertStatus(200);
        $this->getJson("/api/admin/notifications/{$notifId}")->assertStatus(404)->assertJsonPath('success', false);

        // Order destroy & 404 via Admin API
        $this->deleteJson("/api/admin/orders/{$orderId}")->assertStatus(200)->assertJsonMissingPath('data');
        $this->getJson("/api/admin/orders/{$orderId}")->assertStatus(404)->assertJsonPath('success', false);
        $this->putJson("/api/admin/orders/{$orderId}", ['status' => 'completed'])->assertStatus(404);
        $this->deleteJson("/api/admin/orders/{$orderId}")->assertStatus(404);
    }

    public function test_customers_articles_contact_messages_cart_and_wishlists(): void
    {
        Sanctum::actingAs($this->admin);
        Cache::flush();

        // Admin Customer CRUD with avatar upload
        $avatar = UploadedFile::fake()->image('cust.jpg');
        $custStore = $this->post('/api/admin/customers', [
            'name' => 'New Customer',
            'email' => 'newcust@example.com',
            'password' => 'password123',
            'avatar' => $avatar,
        ], ['Accept' => 'application/json']);
        $custStore->assertStatus(201);
        $custId = $custStore->json('data.id');
        $custAvatar = $custStore->json('data.avatar');
        $this->assertFileExists(public_path($custAvatar));

        $this->getJson('/api/admin/customers')->assertStatus(200);
        $this->putJson("/api/admin/customers/{$custId}", ['email' => 'newcust@example.com', 'city' => 'Cairo'])
            ->assertStatus(200)
            ->assertJsonPath('data.city', 'Cairo');
        $this->deleteJson("/api/admin/customers/{$custId}")->assertStatus(200);
        $this->assertFileDoesNotExist(public_path($custAvatar));
        $this->getJson("/api/admin/customers/{$custId}")->assertStatus(404);

        // Admin Articles CRUD + Storefront public read + cache check
        $cover = UploadedFile::fake()->image('article.jpg');
        $artStore = $this->post('/api/admin/articles', [
            'title' => 'Silk Scarf Care',
            'category_tag' => 'Care',
            'excerpt' => 'Short excerpt',
            'content' => '<p>Full content</p>',
            'cover_image' => $cover,
        ], ['Accept' => 'application/json']);
        $artStore->assertStatus(201);
        $artId = $artStore->json('data.id');
        $artCover = $artStore->json('data.cover_image');
        $this->assertFileExists(public_path($artCover));

        $this->getJson('/api/articles')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->getJson("/api/articles/{$artId}")->assertStatus(200);
        $this->getJson("/api/admin/articles/{$artId}")->assertStatus(200);
        DB::table('articles')->where('id', $artId)->update(['title' => 'Stale Title']);
        $this->getJson("/api/admin/articles/{$artId}")->assertJsonPath('data.title', 'Silk Scarf Care');

        $this->putJson("/api/admin/articles/{$artId}", ['title' => 'Silk Scarf Care V2', 'slug' => 'silk-scarf-care'])
            ->assertStatus(200);
        $this->getJson("/api/admin/articles/{$artId}")->assertJsonPath('data.title', 'Silk Scarf Care V2');
        $this->getJson("/api/articles/{$artId}")->assertJsonPath('data.title', 'Silk Scarf Care V2');

        $this->deleteJson("/api/admin/articles/{$artId}")->assertStatus(200);
        $this->assertFileDoesNotExist(public_path($artCover));
        $this->getJson("/api/admin/articles/{$artId}")->assertStatus(404);

        // Storefront public Contact Message store + Admin inbox CRUD
        $msgStore = $this->postJson('/api/contact-messages', [
            'name' => 'Heba',
            'email' => 'heba@example.com',
            'subject' => 'Question',
            'message' => 'Do you ship internationally?',
        ]);
        $msgStore->assertStatus(201);
        $msgId = $msgStore->json('data.id');

        $this->getJson('/api/admin/contact-messages')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->putJson("/api/admin/contact-messages/{$msgId}", ['is_read' => true])->assertStatus(200);
        $this->deleteJson("/api/admin/contact-messages/{$msgId}")->assertStatus(200);
        $this->getJson("/api/admin/contact-messages/{$msgId}")->assertStatus(404);

        // Storefront Cart Items & Wishlists CRUD
        Sanctum::actingAs($this->customer);
        $cartStore = $this->postJson('/api/cart-items', [
            'product_id' => $this->product->id,
            'selected_color' => '#F2EDE4',
            'quantity' => 2,
        ]);
        $cartStore->assertStatus(201);
        $cartId = $cartStore->json('data.id');

        $this->getJson('/api/cart-items')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->putJson("/api/cart-items/{$cartId}", ['quantity' => 4])->assertStatus(200)->assertJsonPath('data.quantity', 4);
        $this->deleteJson("/api/cart-items/{$cartId}")->assertStatus(200);
        $this->assertDatabaseMissing('cart_items', ['id' => $cartId]);
        $this->getJson("/api/cart-items/{$cartId}")->assertStatus(404);

        $wishStore = $this->postJson('/api/wishlists', ['product_id' => $this->product->id]);
        $wishStore->assertStatus(201);
        $wishId = $wishStore->json('data.id');

        $this->getJson('/api/wishlists')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->getJson("/api/wishlists/{$wishId}")->assertStatus(200);
        $this->deleteJson("/api/wishlists/{$wishId}")->assertStatus(200);
        $this->assertDatabaseMissing('wishlists', ['id' => $wishId]);
        $this->getJson("/api/wishlists/{$wishId}")->assertStatus(404);

        // Placing an order ignores client-tampered prices/totals and clears the customer's DB cart
        $this->postJson('/api/cart-items', [
            'product_id' => $this->product->id,
            'selected_color' => '#F2EDE4',
            'quantity' => 2,
        ])->assertStatus(201);
        $this->assertDatabaseHas('cart_items', ['user_id' => $this->customer->id]);

        $syncedOrder = $this->postJson('/api/orders', [
            'shipping_name' => 'Anti Tamper Customer',
            'shipping_phone' => '01000000001',
            'shipping_address' => '15 Zamalek St',
            'shipping_city' => 'Cairo',
            'shipping_cost' => 0,
            'subtotal' => 1.00,
            'total_price' => 1.00,
            'discount_amount' => 999.00,
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 2,
                    'price' => 1.00,
                ],
            ],
        ]);
        $syncedOrder->assertStatus(201)
            ->assertJsonPath('data.subtotal', '600.00')
            ->assertJsonPath('data.shipping_cost', '85.00')
            ->assertJsonPath('data.discount_amount', '0.00')
            ->assertJsonPath('data.total_price', '685.00');

        $this->assertDatabaseMissing('cart_items', ['user_id' => $this->customer->id]);
    }
}
