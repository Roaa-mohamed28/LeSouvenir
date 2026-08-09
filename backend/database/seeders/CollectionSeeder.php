<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * المجموعات الأربع — مصدرها collections في src/data/catalog.ts.
 * التحويل: type "Seasonal"→"seasonal", "Festival"→"festival", "Core"→"core" (تصميم §2.2).
 * ملاحظة: productSlugs تُربط لاحقًا عبر Pivot عند زرع المنتجات (قرار معلّق — انظر التقرير).
 */
class CollectionSeeder extends Seeder
{
    public function run(): void
    {
        $collections = [
            [
                'name' => 'Summer Collection', 'slug' => 'summer-collection', 'type' => 'seasonal',
                'description' => 'Sunlit florals, white tea, and fruit-forward melts for bright rooms.',
                'accent' => '#2F6F73', 'display_order' => 1,
            ],
            [
                'name' => 'Autumn Harvest', 'slug' => 'autumn-harvest', 'type' => 'seasonal',
                'description' => 'Amber, vanilla, spice, and woods for slower evenings.',
                'accent' => '#B76E4C', 'display_order' => 2,
            ],
            [
                'name' => 'Ramadan & Eid', 'slug' => 'ramadan-eid', 'type' => 'festival',
                'description' => 'Oud, rose, musk, and elegant gifting for hosting and celebration.',
                'accent' => '#8F6B36', 'display_order' => 3,
            ],
            [
                'name' => 'Gift Edit', 'slug' => 'gift-edit', 'type' => 'core',
                'description' => 'Curated sets and crowd-pleasing fragrances for thoughtful gifting.',
                'accent' => '#C9184A', 'display_order' => 4,
            ],
        ];

        foreach ($collections as $col) {
            DB::table('collections')->insert([
                'name' => $col['name'],
                'slug' => $col['slug'],
                'type' => $col['type'],
                'description' => $col['description'],
                'image' => null, // المسارات الخارجية لا تُنقل — انظر التقرير
                'accent' => $col['accent'],
                'is_visible' => true,
                'display_order' => $col['display_order'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
