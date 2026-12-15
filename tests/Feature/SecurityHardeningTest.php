<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present_on_web_and_api_responses(): void
    {
        $web = $this->get('/admin/login');
        $web->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy')
            ->assertHeader('Content-Security-Policy');

        $api = $this->getJson('/api/categories');
        $api->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_article_html_sanitizer_strips_xss_payloads_on_store_and_admin_render(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        Sanctum::actingAs($admin);

        $dirty = '<p onclick="alert(1)">Safe paragraph</p><script>alert("xss")</script><img src=x onerror="fetch(\'evil\')"><iframe src="https://evil.test"></iframe><strong>Bold</strong>';

        $createRes = $this->postJson('/api/admin/articles', [
            'title' => 'Security Guide',
            'category_tag' => 'Care',
            'excerpt' => 'Short summary',
            'content' => $dirty,
            'is_published' => true,
        ]);

        $createRes->assertStatus(201);
        $article = Article::findOrFail($createRes->json('data.id'));

        $this->assertStringNotContainsString('<script', $article->content);
        $this->assertStringNotContainsString('onclick', $article->content);
        $this->assertStringNotContainsString('onerror', $article->content);
        $this->assertStringNotContainsString('<iframe', $article->content);
        $this->assertStringContainsString('<p>Safe paragraph</p>', $article->content);
        $this->assertStringContainsString('<strong>Bold</strong>', $article->content);

        // Even if raw unsafe HTML existed directly in DB, safe_content blocks it on Blade view
        $article->forceFill(['content' => '<p>Clean</p><script>window.pwned=1</script>'])->save();

        $this->actingAs($admin)
            ->get("/admin/articles/{$article->id}")
            ->assertStatus(200)
            ->assertSee('<p>Clean</p>', false)
            ->assertDontSee('<script>window.pwned=1</script>', false);
    }

    public function test_disguised_php_or_non_image_uploads_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $category = Category::create(['name' => 'Chiffon', 'slug' => 'chiffon', 'brand' => 'DALILA']);

        Sanctum::actingAs($admin);

        $fakePhp = UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]); ?>');

        $this->postJson('/api/admin/products', [
            'category_id' => $category->id,
            'sku' => 'SEC-001',
            'name' => 'Test Scarf',
            'price' => 250,
            'image' => $fakePhp,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['image']);

        $spoofedJpg = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo "evil"; ?>', 'image/jpeg');

        $this->postJson('/api/admin/products', [
            'category_id' => $category->id,
            'sku' => 'SEC-002',
            'name' => 'Test Scarf 2',
            'price' => 250,
            'image' => $spoofedJpg,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['image']);
    }

    public function test_sql_injection_payload_in_search_and_deactivated_reset_enumeration_protection(): void
    {
        $category = Category::create(['name' => 'Satin', 'slug' => 'satin', 'brand' => 'DALILA']);
        Product::create([
            'category_id' => $category->id,
            'sku' => 'SEC-SQLI-1',
            'name' => 'Emerald Silk Satin',
            'slug' => 'emerald-silk-satin',
            'price' => 450,
            'stock_quantity' => 5,
            'stock_status' => 'available',
            'is_visible' => true,
            'is_draft' => false,
        ]);

        // SQLi string must behave safely as literal search text (0 matches, 200 OK)
        $this->getJson('/api/products?search='.urlencode("' OR '1'='1"))
            ->assertStatus(200)
            ->assertJsonCount(0, 'data.data');

        // Deactivated user with an INVALID reset token must NOT leak 403 account status
        User::factory()->create([
            'email' => 'inactive.user@example.com',
            'is_active' => false,
        ]);

        $this->postJson('/api/auth/reset-password', [
            'token' => 'bogus-token',
            'email' => 'inactive.user@example.com',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertStatus(422);
    }

    public function test_coupon_validation_has_strict_rate_limiter_and_percentage_cap_on_web(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        Sanctum::actingAs($customer);

        $res = $this->postJson('/api/coupons/validate', [
            'code' => 'NOPE',
            'subtotal' => 500,
        ]);
        $res->assertStatus(404)
            ->assertHeader('X-RateLimit-Limit', '15');

        $this->actingAs($admin)
            ->post('/admin/coupons', [
                'code' => 'OVER100',
                'type' => 'percentage',
                'value' => 150,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors(['value']);

        $this->assertDatabaseMissing('coupons', ['code' => 'OVER100']);
    }
}
