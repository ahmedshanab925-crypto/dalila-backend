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

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@dalila.com',
        ]);
    }

    public function test_admin_and_storefront_category_crud_validation_404_images_and_caching(): void
    {
        Sanctum::actingAs($this->admin);
        Cache::flush();

        // Validation error (422)
        $this->postJson('/api/admin/categories', [])->assertStatus(422);

        // Store with image via Admin API
        $img1 = UploadedFile::fake()->image('chiffon.jpg');
        $store = $this->post('/api/admin/categories', [
            'name' => 'Chiffon',
            'subtitle' => 'Light & Flowy',
            'image' => $img1,
            'is_visible' => 1,
        ], ['Accept' => 'application/json']);

        $store->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Chiffon');

        $categoryId = $store->json('data.id');
        $firstImagePath = $store->json('data.image');
        $this->assertStringStartsWith('img/categories/', $firstImagePath);
        $this->assertFileExists(public_path($firstImagePath));

        // Both Storefront and Admin APIs serve cached reads
        $this->getJson('/api/categories')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->getJson("/api/categories/{$categoryId}")->assertStatus(200)->assertJsonPath('data.name', 'Chiffon');
        $this->getJson('/api/admin/categories')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->getJson("/api/admin/categories/{$categoryId}")->assertStatus(200)->assertJsonPath('data.name', 'Chiffon');

        DB::table('categories')->where('id', $categoryId)->update(['name' => 'Bypassed DB Name']);
        $this->getJson("/api/admin/categories/{$categoryId}")->assertJsonPath('data.name', 'Chiffon');
        $this->getJson("/api/categories/{$categoryId}")->assertJsonPath('data.name', 'Chiffon');

        // Update with same slug (unique ignore $id) and replacement image
        $img2 = UploadedFile::fake()->image('chiffon-new.png');
        $update = $this->put("/api/admin/categories/{$categoryId}", [
            'name' => 'Chiffon Updated',
            'slug' => 'chiffon',
            'image' => $img2,
        ], ['Accept' => 'application/json']);

        $update->assertStatus(200)->assertJsonPath('data.name', 'Chiffon Updated');
        $secondImagePath = $update->json('data.image');
        $this->assertFileDoesNotExist(public_path($firstImagePath));
        $this->assertFileExists(public_path($secondImagePath));

        // Cache invalidated across both Admin & Storefront
        $this->getJson("/api/admin/categories/{$categoryId}")->assertJsonPath('data.name', 'Chiffon Updated');
        $this->getJson("/api/categories/{$categoryId}")->assertJsonPath('data.name', 'Chiffon Updated');

        // Destroy removes image from disk
        $this->deleteJson("/api/admin/categories/{$categoryId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonMissingPath('data');
        $this->assertFileDoesNotExist(public_path($secondImagePath));

        // Explicit 404 checks
        $this->getJson('/api/categories/99999')->assertStatus(404)->assertJsonPath('success', false);
        $this->getJson('/api/admin/categories/99999')->assertStatus(404)->assertJsonPath('success', false)->assertJsonMissingPath('data');
        $this->putJson('/api/admin/categories/99999', ['name' => 'Ghost'])->assertStatus(404)->assertJsonPath('success', false);
        $this->deleteJson('/api/admin/categories/99999')->assertStatus(404)->assertJsonPath('success', false);
    }

    public function test_admin_and_storefront_product_crud_validation_404_multi_images_and_caching(): void
    {
        Sanctum::actingAs($this->admin);
        Cache::flush();

        $category = Category::create([
            'name' => 'Satin',
            'slug' => 'satin',
            'brand' => 'DALILA',
        ]);

        // Validation error (422)
        $this->postJson('/api/admin/products', ['name' => 'Missing Fields'])->assertStatus(422);

        // Store with primary image + gallery image + JSON colors string
        $primary = UploadedFile::fake()->image('primary.jpg');
        $gallery = UploadedFile::fake()->image('gallery.webp');

        $store = $this->post('/api/admin/products', [
            'category_id' => $category->id,
            'sku' => '021299',
            'name' => 'Emerald Silk Satin',
            'price' => 420.00,
            'discount_percentage' => 10,
            'stock_quantity' => 25,
            'colors' => json_encode(['#1E564E', '#D6C5B3']),
            'image' => $primary,
            'images' => [$gallery],
        ], ['Accept' => 'application/json']);

        $store->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sku', '021299')
            ->assertJsonCount(2, 'data.images');

        $productId = $store->json('data.id');
        $storedPaths = collect($store->json('data.images'))->pluck('image_path')->all();
        foreach ($storedPaths as $p) {
            $this->assertFileExists(public_path($p));
        }

        // Index & show cached on Storefront and Admin
        $this->getJson('/api/products')->assertStatus(200)->assertJsonPath('data.total', 1);
        $this->getJson("/api/products/{$productId}")->assertStatus(200)->assertJsonPath('data.name', 'Emerald Silk Satin');
        $this->getJson('/api/admin/products')->assertStatus(200)->assertJsonPath('data.total', 1);
        $this->getJson("/api/admin/products/{$productId}")->assertStatus(200)->assertJsonPath('data.name', 'Emerald Silk Satin');

        DB::table('products')->where('id', $productId)->update(['name' => 'Stale Test']);
        $this->getJson("/api/admin/products/{$productId}")->assertJsonPath('data.name', 'Emerald Silk Satin');

        // Update keeping same SKU & slug, replacing primary image
        $replacement = UploadedFile::fake()->image('replacement.jpg');
        $update = $this->put("/api/admin/products/{$productId}", [
            'sku' => '021299',
            'slug' => 'emerald-silk-satin',
            'name' => 'Emerald Silk Satin V2',
            'price' => 450.00,
            'image' => $replacement,
        ], ['Accept' => 'application/json']);

        $update->assertStatus(200)->assertJsonPath('data.name', 'Emerald Silk Satin V2');
        $newPrimaryPath = $update->json('data.primary_image.image_path');
        $this->assertFileDoesNotExist(public_path($storedPaths[0]));
        $this->assertFileExists(public_path($newPrimaryPath));

        // Cache invalidated on update
        $this->getJson("/api/admin/products/{$productId}")->assertJsonPath('data.name', 'Emerald Silk Satin V2');
        $this->getJson("/api/products/{$productId}")->assertJsonPath('data.name', 'Emerald Silk Satin V2');

        // Guard: deleting a category with linked products is rejected (422)
        $this->deleteJson("/api/admin/categories/{$category->id}")
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Destroy removes all remaining images from disk
        $remainingPaths = Product::with('images')->find($productId)->images->pluck('image_path')->all();
        $this->deleteJson("/api/admin/products/{$productId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonMissingPath('data');

        foreach ($remainingPaths as $p) {
            $this->assertFileDoesNotExist(public_path($p));
        }

        // Explicit 404 checks
        $this->getJson('/api/products/99999')->assertStatus(404)->assertJsonPath('success', false);
        $this->getJson('/api/admin/products/99999')->assertStatus(404)->assertJsonPath('success', false)->assertJsonMissingPath('data');
        $this->putJson('/api/admin/products/99999', ['name' => 'Ghost'])->assertStatus(404)->assertJsonPath('success', false);
        $this->deleteJson('/api/admin/products/99999')->assertStatus(404)->assertJsonPath('success', false);
    }
}
