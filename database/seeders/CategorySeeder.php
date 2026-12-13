<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed the storefront categories extracted from dalila-scarves.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Chiffon',
                'slug' => 'chiffon',
                'subtitle' => 'Light & Flowy',
                'description' => 'Featherlight, breathable georgette and crepe chiffon hijabs designed for effortless drape all day.',
                'image' => 'img/categories/cat-chiffon.png',
                'is_visible' => true,
                'is_best_seller' => true,
                'is_draft' => false,
            ],
            [
                'name' => 'Cotton',
                'slug' => 'cotton',
                'subtitle' => 'Breathable & Everyday',
                'description' => 'Premium organic modal-cotton blends crafted for everyday comfort and warm-weather breathability.',
                'image' => 'img/categories/cat-cotton.png',
                'is_visible' => true,
                'is_best_seller' => true,
                'is_draft' => false,
            ],
            [
                'name' => 'Satin',
                'slug' => 'satin',
                'subtitle' => 'Smooth & Elegant',
                'description' => 'Luminous mulberry silk-touch satin scarves tailored for occasions and refined evening wear.',
                'image' => 'img/categories/cat-satin.png',
                'is_visible' => true,
                'is_best_seller' => false,
                'is_draft' => false,
            ],
            [
                'name' => 'Jacquard',
                'slug' => 'jacquard',
                'subtitle' => 'Rich & Textured',
                'description' => 'Intricately loomed tonal jacquard weaves offering artisanal texture and timeless sophistication.',
                'image' => 'img/categories/cat-jacquard.png',
                'is_visible' => true,
                'is_best_seller' => false,
                'is_draft' => false,
            ],
            [
                'name' => 'Pleated',
                'slug' => 'pleated',
                'subtitle' => 'Modern & Chic',
                'description' => 'Structured micro-pleated scarves that hold clean volume gracefully with zero ironing required.',
                'image' => 'img/categories/cat-pleated.png',
                'is_visible' => true,
                'is_best_seller' => true,
                'is_draft' => false,
            ],
            [
                'name' => 'Printed',
                'slug' => 'printed',
                'subtitle' => 'Bold & Unique',
                'description' => 'Signature hand-drawn botanical and coastal prints created in-house for expressive modest styling.',
                'image' => 'img/categories/cat-printed.png',
                'is_visible' => true,
                'is_best_seller' => false,
                'is_draft' => false,
            ],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(
                ['slug' => $cat['slug']],
                array_merge(['brand' => 'DALILA'], $cat)
            );
        }
    }
}
