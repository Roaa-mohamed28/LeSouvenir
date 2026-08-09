<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * ProductSeeder — زرع المنتجات من src/data/catalog.ts (تحويل ميكانيكي حرفي).
 *
 * قرارات موثقة (انظر FRONTEND_INTEGRATION_REPORT.md):
 * - الصور الخارجية (unsplash) لا تُنقل إلى الـDB (قرار مرحلة الـDatabase):
 *   product_images تُترك فارغة وimage = null — الـFrontend يحلّ الصور من
 *   خريطة fallback محلية (catalog) بنفس الـslug (طبقة Adapter، ليست Business Logic).
 * - stock_quantity = NULL (مخزون غير متتبَّع) لكل المنتجات لأن الكتالوج الحالي
 *   كلها inStock: true — سلوك "متاح دائمًا" مطابق للتطبيق الحالي.
 * - discount_percent محسوب من (1 − price/original_price) بنفس تقريب الكود.
 * - product_collection: تُربط فقط المجموعات الموجودة فعلًا في الـDB
 *   (أسماء مثل "Best Sellers"/"New Arrivals" لا وجود لها كـCollections — تُتخطى).
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categoryIdBySlug = DB::table('categories')->pluck('id', 'slug')->toArray();
        $collectionIdBySlug = DB::table('collections')->pluck('id', 'slug')->toArray();
        $scentIds = DB::table('scents')->pluck('id', 'slug')->toArray();

        // slug => slug المجموعات الموجودة (المطابقة من الكتالوج)
        $products = [
            [
                'slug' => 'rose-oud-wax-melt',
                'name' => 'Rose & Oud',
                'subtitle' => 'Wax Melt Clamshell',
                'category_slug' => 'wax-melts',
                'price' => 8.99,
                'description' => 'Fresh rose petals, warm oud wood, and soft amber create a romantic home fragrance with real staying power.',
                'notes' => ['top' => ['Bulgarian rose', 'Pink peony'], 'heart' => ['Turkish rose', 'Jasmine'], 'base' => ['Oud', 'Amber', 'Musk']],
                'burn_time' => 'Up to 12 hours per cube',
                'ingredients' => 'Soy wax blend, premium fragrance oil, cosmetic-safe dye',
                'how_to_use' => 'Place one or two cubes in a clean warmer dish and melt with a tealight or approved electric burner.',
                'safety' => 'Never leave melting wax unattended. Keep away from children, pets, drafts, and water.',
                'is_featured' => true,
                'scents' => true, // كل العطور
                'collections' => ['ramadan-eid'],
            ],
            [
                'slug' => 'vanilla-noir-candle',
                'name' => 'Vanilla Noir',
                'subtitle' => 'Luxury Soy Candle',
                'category_slug' => 'candles',
                'price' => 24.99,
                'description' => 'Velvety vanilla, smoked sandalwood, and dark tonka make this a polished evening candle.',
                'notes' => ['top' => ['Vanilla bean', 'Tonka'], 'heart' => ['Sandalwood', 'Caramel'], 'base' => ['Musk', 'Amber', 'Smokewood']],
                'burn_time' => 'Up to 45 hours',
                'ingredients' => '100% soy wax, premium fragrance oil, cotton wick',
                'how_to_use' => 'Trim wick to 5mm before each burn. Let the first burn reach a full melt pool.',
                'safety' => 'Burn within sight on a heat-resistant surface. Do not burn longer than four hours.',
                'is_featured' => true,
                'collections' => ['autumn-harvest'],
            ],
            [
                'slug' => 'jasmine-dreams-wax-melt',
                'name' => 'Jasmine Dreams',
                'subtitle' => 'Wax Melt Clamshell',
                'category_slug' => 'wax-melts',
                'price' => 7.99,
                'description' => 'White tea, star jasmine, and a clean coconut finish for soft daylight fragrance.',
                'notes' => ['top' => ['White tea', 'Green leaf'], 'heart' => ['Star jasmine', 'Gardenia'], 'base' => ['Coconut', 'Soft musk']],
                'burn_time' => 'Up to 12 hours per cube',
                'ingredients' => 'Soy wax blend and premium fragrance oil',
                'how_to_use' => 'Use one or two cubes in your wax burner and refresh once the scent has faded.',
                'safety' => 'Keep the burner level, supervised, and out of reach.',
                'is_featured' => false,
                'scents' => true,
                'collections' => ['summer-collection'],
            ],
            [
                'slug' => 'amber-sandalwood-pillar',
                'name' => 'Amber & Sandalwood',
                'subtitle' => 'Handmade Pillar Candle',
                'category_slug' => 'candles',
                'price' => 29.99,
                'description' => 'Golden amber and creamy sandalwood in a hand-poured pillar for slow, grounded evenings.',
                'notes' => ['top' => ['Golden amber', 'Bergamot'], 'heart' => ['Sandalwood', 'Cedar'], 'base' => ['Vanilla', 'Tonka', 'Musk']],
                'burn_time' => 'Up to 60 hours',
                'ingredients' => 'Soy and coconut wax blend, premium fragrance oil, wood wick',
                'how_to_use' => 'Trim the wick before lighting and place the candle on a suitable plate.',
                'safety' => 'Pillar candles must be burned on a heat-safe holder away from fabrics.',
                'is_featured' => true,
                'collections' => ['autumn-harvest'],
            ],
            [
                'slug' => 'cherry-blossom-burner',
                'name' => 'Cherry Blossom',
                'subtitle' => 'Ceramic Wax Burner',
                'category_slug' => 'wax-burners',
                'price' => 34.99,
                'description' => 'A hand-painted ceramic burner with a delicate floral finish and a generous melting dish.',
                'notes' => ['top' => [], 'heart' => [], 'base' => []],
                'burn_time' => null,
                'ingredients' => 'Glazed ceramic',
                'how_to_use' => 'Place a tealight below the dish and add wax melts to the top well.',
                'safety' => 'Surfaces become hot. Let the burner cool fully before handling.',
                'is_featured' => false,
                'collections' => [],
            ],
            [
                'slug' => 'oud-musk-candle',
                'name' => 'Oud & Musk',
                'subtitle' => 'Luxury Soy Candle',
                'category_slug' => 'candles',
                'price' => 26.99,
                'original_price' => 34.99,
                'description' => 'Smoky oud, white musk, incense, and saffron inspired by warm Arabian evenings.',
                'notes' => ['top' => ['Incense', 'Saffron'], 'heart' => ['Oud wood', 'Rose'], 'base' => ['White musk', 'Amber', 'Patchouli']],
                'burn_time' => 'Up to 50 hours',
                'ingredients' => 'Soy wax, premium fragrance oil, cotton wick',
                'how_to_use' => 'Trim wick to 5mm and burn until the wax pool reaches the edge.',
                'safety' => 'Keep away from drafts and never move while burning.',
                'is_featured' => false,
                'collections' => ['ramadan-eid'],
            ],
            [
                'slug' => 'peony-lychee-wax-melt',
                'name' => 'Peony & Lychee',
                'subtitle' => 'Wax Melt Clamshell',
                'category_slug' => 'wax-melts',
                'price' => 8.99,
                'description' => 'Juicy lychee, soft peony, and clean cedar make a fresh spring signature.',
                'notes' => ['top' => ['Lychee', 'Pink grapefruit'], 'heart' => ['Peony', 'Rose'], 'base' => ['Musk', 'White cedar']],
                'burn_time' => 'Up to 12 hours per cube',
                'ingredients' => 'Soy wax blend and fragrance oil',
                'how_to_use' => 'Melt one cube at a time for smaller rooms or two cubes for open spaces.',
                'safety' => 'Use only with approved wax warmers.',
                'is_featured' => false,
                'scents' => true,
                'collections' => [],
            ],
            [
                'slug' => 'signature-gift-set',
                'name' => 'Signature Ritual Set',
                'subtitle' => 'Wax Melts, Burner & Matches',
                'category_slug' => 'gift-sets',
                'price' => 49.99,
                'description' => 'A ready-to-gift fragrance ritual with a ceramic burner, three melts, and long matches.',
                'notes' => ['top' => ['Seasonal selection'], 'heart' => ['Floral blends'], 'base' => ['Amber woods']],
                'burn_time' => null,
                'ingredients' => 'Ceramic burner, soy wax melts, safety matches, recyclable gift box',
                'how_to_use' => 'Open the set, choose a melt, and follow the included care card.',
                'safety' => 'Includes flame-based accessories. Gift only to suitable recipients.',
                'is_featured' => true,
                'collections' => ['gift-edit'],
            ],
            [
                'slug' => 'pure-soy-unscented-tealights',
                'name' => 'Pure Soy Unscented Tealights',
                'subtitle' => 'Pack of 8 Tealights',
                'category_slug' => 'tealights',
                'price' => 6.99,
                'description' => 'Hand-poured 100% soy wax unscented tealights designed for smooth, long-lasting burning under your favorite wax warmers.',
                'notes' => ['top' => ['Clean wax'], 'heart' => ['Unscented'], 'base' => ['Cotton wick']],
                'burn_time' => 'Up to 5 hours per tealight',
                'ingredients' => '100% natural soy wax, lead-free cotton wick, recyclable aluminum cup',
                'how_to_use' => 'Place inside the lower chamber of your ceramic wax burner and light carefully with matches.',
                'safety' => 'Never burn unattended or near flammable objects.',
                'is_featured' => true,
                'collections' => [],
            ],
            [
                'slug' => 'golden-vanilla-tealights',
                'name' => 'Golden Vanilla Tealights',
                'subtitle' => 'Pack of 6 Scented Tealights',
                'category_slug' => 'tealights',
                'price' => 9.99,
                'description' => 'Softly scented vanilla bean tealights to add warmth and subtle ambient fragrance to any intimate corner.',
                'notes' => ['top' => ['Warm vanilla'], 'heart' => ['Sweet amber'], 'base' => ['Tonka bean']],
                'burn_time' => 'Up to 4.5 hours per tealight',
                'ingredients' => 'Soy wax blend, vanilla fragrance oil, cotton wick',
                'how_to_use' => 'Place in candle holders or use on heat-resistant surfaces.',
                'safety' => 'Keep out of reach of children and drafts.',
                'is_featured' => false,
                'collections' => [],
            ],
            [
                'slug' => 'mini-wax-melt-box',
                'name' => 'Mini Wax Melt Box',
                'subtitle' => 'Assorted Scented Wax Melt Box',
                'category_slug' => 'wax-melts',
                'price' => 12.99,
                'description' => 'Our signature artisanal wax melt box. Select your favorite scent variant to suit your daily home mood.',
                'notes' => ['top' => ['Custom fragrance blend'], 'heart' => ['Pure essential oils'], 'base' => ['Velvety soy wax']],
                'burn_time' => 'Up to 16 hours per portion',
                'ingredients' => 'Soy wax blend, luxury fragrance oils, botanical pigments',
                'how_to_use' => 'Select your scent, place one or two pieces into your warmer, and enjoy.',
                'safety' => 'Keep warmer away from drafts and out of reach of pets and children.',
                'is_featured' => true,
                'scents' => true,
                'collections' => [],
            ],
        ];

        foreach ($products as $data) {
            $categoryId = $categoryIdBySlug[$data['category_slug']] ?? null;
            if ($categoryId === null) {
                continue; // فئة غير موجودة — لا نزرع (لا نكسر العملية)
            }

            $originalPrice = $data['original_price'] ?? null;
            $discountPercent = null;
            if ($originalPrice !== null && $originalPrice > 0) {
                $discountPercent = round((1 - ($data['price'] / $originalPrice)) * 100, 2);
            }

            $productId = DB::table('products')->insertGetId([
                'category_id' => $categoryId,
                'name' => $data['name'],
                'slug' => $data['slug'],
                'subtitle' => $data['subtitle'],
                'description' => $data['description'],
                'price' => $data['price'],
                'original_price' => $originalPrice,
                'discount_percent' => $discountPercent,
                'image' => null, // الصور الخارجية لا تُنقل — الـFrontend يحلّها (Adapter)
                'is_featured' => $data['is_featured'],
                'stock_quantity' => null, // مخزون غير متتبَّع (متاح دائمًا — كالكتالوج الحالي)
                'burn_time' => $data['burn_time'],
                'ingredients' => $data['ingredients'],
                'how_to_use' => $data['how_to_use'],
                'safety' => $data['safety'],
                'notes' => json_encode($data['notes']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // العطور (Pivot) — "كل العطور" = كل الـ14 عطرًا في المكتبة
            if (! empty($data['scents'])) {
                foreach ($scentIds as $scentId) {
                    DB::table('product_scents')->insert([
                        'product_id' => $productId,
                        'scent_id' => $scentId,
                        'price_adjustment' => 0,
                        'is_available' => true,
                        'image' => null,
                        'display_order' => 1,
                    ]);
                }
            }

            // المجموعات (Pivot) — المطابقة الموجودة فقط
            foreach ($data['collections'] ?? [] as $collectionSlug) {
                $collectionId = $collectionIdBySlug[$collectionSlug] ?? null;
                if ($collectionId === null) {
                    continue;
                }
                DB::table('product_collection')->insert([
                    'product_id' => $productId,
                    'collection_id' => $collectionId,
                    'display_order' => 1,
                ]);
            }
        }
    }
}
