<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    /**
     * Seed the exact editorial blog articles extracted from dalila-scarves.
     */
    public function run(): void
    {
        $author = User::where('role', 'admin')->first() ?? User::first();

        $articlesData = [
            [
                'title' => 'How to Choose the Right Hijab Fabric for Your Face Shape and Daily Look',
                'slug' => 'choose-right-hijab-fabric',
                'category_tag' => 'Styling',
                'cover_image' => 'img/articles/blog-featured.png',
                'excerpt' => 'Discover the secrets of effortless drape with our comprehensive guide to luxury fabrics. From soft washed silk to breathable modal.',
                'content' => '<p>Choosing the right hijab fabric transforms not only how an outfit feels through a twelve-hour day, but how effortlessly your scarf frames your features. Lighter weaves like georgette chiffon skim softly near the jawline without adding width, making them a natural match for effortless everyday lengthening.</p><p>For busy mornings when stability matters most, matte long-staple cotton and breathable modal naturally contour along the crown without constant readjustment. Pair a tonal bamboo underscarf underneath slicked-back hair to anchor slicker weaves cleanly from morning coffee to evening errands.</p><p>When stepping into an understated celebration or formal gathering, lustrous mulberry satin offers sculptural movement that catches candlelight subtly while maintaining clean fold lines around the shoulders.</p>',
                'is_published' => true,
                'published_at' => now()->subDays(2),
            ],
            [
                'title' => 'Top Trending Hijab Colors for This Season',
                'slug' => 'top-trending-colors',
                'category_tag' => 'Styling',
                'cover_image' => 'img/articles/blog-trending-colors.png',
                'excerpt' => "Dusty rose and sage green lead this season's palette for a soft, radiant look.",
                'content' => '<p>This season marks a quiet shift away from stark high-contrast shades toward mineral-infused neutrals inspired by sunlit plaster and desert flora. Leading the edit are soft botanical sage and muted dusty rose—two hues that flatter across warm, neutral, and cool undertones alike.</p><p>Pair dusty rose with oat linen, taupe trench coats, or cocoa tailoring for a gentle warmth near the complexion. When wearing monochrome cream or charcoal ensembles, a whisper-light sage chiffon scarf introduces organic depth without competing for attention.</p>',
                'is_published' => true,
                'published_at' => now()->subDays(5),
            ],
            [
                'title' => 'The Difference Between Heavy Crepe and Breathable Modal',
                'slug' => 'crepe-vs-modal',
                'category_tag' => 'Fabric care',
                'cover_image' => 'img/articles/blog-crepe-modal.png',
                'excerpt' => 'A detailed comparison to help you choose the ideal fabric.',
                'content' => '<p>While heavy crepe and modal frequently share similar muted dye lots, their hand-feel and architectural drape serve distinct moments in your week. Heavy crepe carries a subtle pebbled grain that stays crisp along the chest and resists wind displacement outdoors.</p><p>Breathable modal, spun from sustainably sourced beechwood cellulose, drapes like cool liquid silk yet maintains a soft matte finish. Choose modal when prioritizing featherlight thermoregulation, and reach for crepe whenever structured tailoring calls for clean geometry.</p>',
                'is_published' => true,
                'published_at' => now()->subDays(8),
            ],
            [
                'title' => 'Secrets the Softness of Chiffon and Satin',
                'slug' => 'chiffon-satin-softness',
                'category_tag' => 'Fabric care',
                'cover_image' => 'img/articles/blog-chiffon-satin.png',
                'excerpt' => 'Simple steps for washing, steaming, and storing silk.',
                'content' => '<p>Delicate silk-touch weaves reward gentle habits with years of untouched sheen. High heat and harsh agitation gradually dull lustrous fibers, whereas a five-minute cool soak with mild detergent preserves natural elasticity and border stitches.</p><p>After rinsing in cool running water, lay the scarf flat on an absorbent cotton towel, roll gently to blot excess moisture, and finish with vertical low-temperature steam rather than direct iron contact.</p>',
                'is_published' => true,
                'published_at' => now()->subDays(11),
            ],
            [
                'title' => 'Inside Our Atelier: Crafting Fluid Modest Silks',
                'slug' => 'cairo-atelier-story',
                'category_tag' => 'Brand stories',
                'cover_image' => 'img/articles/prod-cotton.jpg',
                'excerpt' => 'How intentional micro-rolled edges and balanced proportions define every DALILA silhouette.',
                'content' => '<p>Every DALILA scarf starts as a conversation about proportion and movement. Standard scarves often feel inches too narrow for effortless modest coverage; our atelier calibrates generous lengths that wrap gracefully without stiffness.</p><p>Before a shade joins our permanent collection, swatch samples are tested under overcast morning light, studio tungsten, and warm late-afternoon sun so colors never flatten unexpectedly.</p>',
                'is_published' => true,
                'published_at' => now()->subDays(15),
            ],
            [
                'title' => 'Three Effortless Drapes for Busy Work Mornings',
                'slug' => 'work-morning-drapes',
                'category_tag' => 'Styling',
                'cover_image' => 'img/articles/prod-chiffon.jpg',
                'excerpt' => 'Quick two-minute wrapping silhouettes that stay polished from morning commute to dinner.',
                'content' => '<p>Polished weekday dressing works best when wrapping takes seconds rather than mirrors and adjustments. Start with a 70/30 drape ratio, secure cleanly under the chin with a snag-free magnetic closure, and sweep the longer tail neatly over the opposite shoulder.</p><p>For blazer days, tucking the shorter front edge smoothly inside your structured collar locks everything neatly in place while letting fine pleated texture peek cleanly along the neckline.</p>',
                'is_published' => true,
                'published_at' => now()->subDays(20),
            ],
            [
                'title' => 'Botanical Motifs and Timeless Printed Elegance',
                'slug' => 'botanical-print-story',
                'category_tag' => 'Brand stories',
                'cover_image' => 'img/articles/prod-floral.jpg',
                'excerpt' => 'From hand-sketched olive foliage to mineral-toned borders across our square collection.',
                'content' => '<p>Great prints whisper rather than shout. Rather than repeating dense graphic motifs edge-to-edge, our studio positions hand-illustrated olive stems near outer borders so calm cream and ivory silk panels softly frame the face.</p><p>Folded diagonally over crisp knitwear or tied loosely around structured handbags, botanical squares bridge heirloom modesty with modern minimal wardrobes.</p>',
                'is_published' => true,
                'published_at' => now()->subDays(25),
            ],
        ];

        foreach ($articlesData as $article) {
            Article::updateOrCreate(
                ['slug' => $article['slug']],
                array_merge(['author_id' => $author?->id], $article)
            );
        }
    }
}
