<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the exact scarf catalog extracted from dalila-scarves.
     */
    public function run(): void
    {
        $categories = Category::pluck('id', 'slug');

        $productsData = [
            [
                'category_slug' => 'chiffon',
                'sku' => '021231',
                'name' => 'Soft Chiffon Scarf',
                'slug' => 'soft-chiffon-scarf',
                'description' => 'A lightweight, breathable chiffon with a soft drape that holds its shape all day.',
                'price' => 650.00,
                'discount_percentage' => 40,
                'stock_quantity' => 45,
                'stock_status' => 'available',
                'sales_count' => 184,
                'colors' => ['#568276', '#d9cdb8', '#1c2321'],
                'is_visible' => true,
                'is_best_seller' => true,
                'is_draft' => false,
                'images' => [
                    'img/products/prod-chiffon.jpg',
                    'img/products/prod-chiffon-hang.jpg',
                ],
            ],
            [
                'category_slug' => 'satin',
                'sku' => '021232',
                'name' => 'Satin Elegance Scarf',
                'slug' => 'satin-elegance-scarf',
                'description' => 'Luminous mulberry-finish satin square scarf with delicate botanical motif and tailored sage border.',
                'price' => 650.00,
                'discount_percentage' => 40,
                'stock_quantity' => 32,
                'stock_status' => 'available',
                'sales_count' => 142,
                'colors' => ['#568276', '#e3d6c4', '#1c2321'],
                'is_visible' => true,
                'is_best_seller' => false,
                'is_draft' => false,
                'images' => [
                    'img/products/prod-satin.jpg',
                    'img/products/prod-floral.jpg',
                    'img/products/prod-chiffon.jpg',
                ],
            ],
            [
                'category_slug' => 'printed',
                'sku' => '021233',
                'name' => 'Printed Floral Scarf',
                'slug' => 'printed-floral-scarf',
                'description' => 'Silky modal-blend scarf adorned with hand-drawn olive botanical leaves and soft mint edging.',
                'price' => 750.00,
                'discount_percentage' => 40,
                'stock_quantity' => 38,
                'stock_status' => 'available',
                'sales_count' => 129,
                'colors' => ['#6d7b56', '#d9cdb8', '#1c2321'],
                'is_visible' => true,
                'is_best_seller' => false,
                'is_draft' => false,
                'images' => [
                    'img/products/prod-floral.jpg',
                    'img/products/prod-satin.jpg',
                    'img/products/prod-textured.jpg',
                ],
            ],
            [
                'category_slug' => 'jacquard',
                'sku' => '021234',
                'name' => 'Textured Scarf',
                'slug' => 'textured-scarf',
                'description' => 'Richly woven jacquard shawl in fresh mint-sage paisley finished with soft artisanal fringe.',
                'price' => 850.00,
                'discount_percentage' => 0,
                'stock_quantity' => 24,
                'stock_status' => 'available',
                'sales_count' => 210,
                'colors' => ['#568276', '#d9cdb8', '#1c2321'],
                'is_visible' => true,
                'is_best_seller' => true,
                'is_draft' => false,
                'images' => [
                    'img/products/prod-textured.jpg',
                    'img/products/prod-cotton.jpg',
                    'img/products/prod-chiffon.jpg',
                ],
            ],
            [
                'category_slug' => 'cotton',
                'sku' => '021235',
                'name' => 'Classic Cotton Scarf',
                'slug' => 'classic-cotton-scarf',
                'description' => 'Breathable everyday woven cotton hijab in deep emerald with delicate hand-knotted tassels.',
                'price' => 650.00,
                'discount_percentage' => 40,
                'stock_quantity' => 60,
                'stock_status' => 'available',
                'sales_count' => 176,
                'colors' => ['#0f544d', '#d9cdb8', '#1c2321'],
                'is_visible' => true,
                'is_best_seller' => true,
                'is_draft' => false,
                'images' => [
                    'img/products/prod-cotton.jpg',
                    'img/products/prod-cotton-blend.jpg',
                    'img/products/prod-chiffon.jpg',
                ],
            ],
            [
                'category_slug' => 'cotton',
                'sku' => '021236',
                'name' => 'Cotton Blend Scarf',
                'slug' => 'cotton-blend-scarf',
                'description' => 'Ultra-soft sage cotton-modal blend designed for effortless everyday draping and comfort.',
                'price' => 650.00,
                'discount_percentage' => 40,
                'stock_quantity' => 28,
                'stock_status' => 'available',
                'sales_count' => 95,
                'colors' => ['#7d958c', '#e3d6c4', '#1c2321'],
                'is_visible' => true,
                'is_best_seller' => false,
                'is_draft' => false,
                'images' => [
                    'img/products/prod-cotton-blend.jpg',
                    'img/products/prod-chiffon.jpg',
                    'img/products/prod-cotton.jpg',
                ],
            ],
            [
                'category_slug' => 'cotton',
                'sku' => '021237',
                'name' => 'Everyday Breeze Hijab',
                'slug' => 'everyday-breeze-hijab',
                'description' => 'Cozy textured cable-knit everyday wrap in warm taupe-sand designed for effortless warmth and comfort.',
                'price' => 600.00,
                'discount_percentage' => 30,
                'stock_quantity' => 41,
                'stock_status' => 'available',
                'sales_count' => 153,
                'colors' => ['#a79989', '#d9cdb8', '#1c2321'],
                'is_visible' => true,
                'is_best_seller' => true,
                'is_draft' => false,
                'images' => [
                    'img/products/col-everyday.jpg',
                    'img/products/prod-cotton-blend.jpg',
                    'img/products/prod-cotton.jpg',
                ],
            ],
            [
                'category_slug' => 'satin',
                'sku' => '021238',
                'name' => 'Occasion Pearl Wrap',
                'slug' => 'occasion-pearl-wrap',
                'description' => 'Luminous pearl-ivory pashmina shawl tailored for weddings, receptions, and refined evening occasions.',
                'price' => 720.00,
                'discount_percentage' => 25,
                'stock_quantity' => 19,
                'stock_status' => 'available',
                'sales_count' => 118,
                'colors' => ['#efe9df', '#c4bfb4', '#bf9891'],
                'is_visible' => true,
                'is_best_seller' => false,
                'is_draft' => false,
                'images' => [
                    'img/products/col-occasions.jpg',
                    'img/products/prod-satin.jpg',
                    'img/products/prod-floral.jpg',
                ],
            ],
            [
                'category_slug' => 'printed',
                'sku' => '021239',
                'name' => 'Summer Breeze Scarf',
                'slug' => 'summer-breeze-scarf',
                'description' => 'Ultra-light coastal resort scarf in vibrant Mediterranean prints that stays cool and breezy under warm sun.',
                'price' => 600.00,
                'discount_percentage' => 40,
                'stock_quantity' => 0,
                'stock_status' => 'sold_out',
                'sales_count' => 164,
                'colors' => ['#568276', '#bf9891', '#e3d6c4'],
                'is_visible' => true,
                'is_best_seller' => false,
                'is_draft' => false,
                'images' => [
                    'img/products/col-summer.jpg',
                    'img/products/prod-floral.jpg',
                    'img/products/prod-chiffon.jpg',
                ],
            ],
            [
                'category_slug' => 'pleated',
                'sku' => '021240',
                'name' => 'Workwear Tailored Scarf',
                'slug' => 'workwear-tailored-scarf',
                'description' => 'Structured navy-slate woven scarf crafted for crisp all-day polish from morning meetings to evening errands.',
                'price' => 800.00,
                'discount_percentage' => 40,
                'stock_quantity' => 36,
                'stock_status' => 'available',
                'sales_count' => 87,
                'colors' => ['#2b3d4f', '#c4bfb4', '#1c2321'],
                'is_visible' => true,
                'is_best_seller' => true,
                'is_draft' => false,
                'images' => [
                    'img/products/col-workwear.jpg',
                    'img/products/prod-cotton.jpg',
                    'img/products/prod-textured.jpg',
                ],
            ],
        ];

        foreach ($productsData as $item) {
            $slug = $item['category_slug'];
            if (! isset($categories[$slug])) {
                throw new \RuntimeException("Category slug [{$slug}] was not found while seeding product [{$item['name']}].");
            }
            $categoryId = $categories[$slug];
            $images = $item['images'];
            unset($item['category_slug'], $item['images']);

            $product = Product::updateOrCreate(
                ['sku' => $item['sku']],
                array_merge([
                    'category_id' => $categoryId,
                    'brand' => 'DALILA',
                ], $item)
            );

            $product->images()->delete();
            foreach ($images as $sortOrder => $imagePath) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $imagePath,
                    'is_primary' => $sortOrder === 0,
                    'sort_order' => $sortOrder,
                ]);
            }
        }
    }
}
