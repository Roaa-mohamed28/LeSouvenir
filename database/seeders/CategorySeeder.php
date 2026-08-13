<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * الفئات الخمس الثابتة — مصدرها categories + seedCategoryCards في src/data/catalog.ts.
 * display_order = ترتيب الظهور في الكود (1..5)، is_archived = false.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Wax Melts', 'slug' => 'wax-melts', 'copy' => 'Clamshell melts with generous fragrance throw and easy scent switching.'],
            ['name' => 'Candles', 'slug' => 'candles', 'copy' => 'Pure soy candles hand-poured for elegant everyday rituals and soft glow.'],
            ['name' => 'Wax Burners', 'slug' => 'wax-burners', 'copy' => 'Ceramic warmers that look beautiful between fragrance moments.'],
            ['name' => 'Gift Sets', 'slug' => 'gift-sets', 'copy' => 'Curated ritual boxes designed for thoughtful and effortless gifting.'],
            ['name' => 'Tealights', 'slug' => 'tealights', 'copy' => 'Natural soy tealights for warmer dishes and warm ambient accent lights.'],
        ];

        foreach ($categories as $index => $cat) {
            DB::table('categories')->insert([
                'name' => $cat['name'],
                'slug' => $cat['slug'],
                'copy' => $cat['copy'],
                'image' => null, // المسارات الخارجية (unsplash) لا تُنقل إلى الـDB — انظر تقرير التنفيذ
                'is_archived' => false,
                'display_order' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
