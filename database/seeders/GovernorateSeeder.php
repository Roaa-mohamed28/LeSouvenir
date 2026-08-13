<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * المحافظات وتكلفة الشحن — مصدرها seedSettings.delivery.governorates في src/data/catalog.ts.
 *
 * التحويل: الاسم كان مدمجًا "Cairo / القاهرة" → name_en + name_ar منفصلان (تصميم §2.2).
 * cost → shipping_cost، والترتيب 1..N.
 */
class GovernorateSeeder extends Seeder
{
    public function run(): void
    {
        $governorates = [
            ['name_en' => 'Cairo', 'name_ar' => 'القاهرة', 'shipping_cost' => 40.00],
            ['name_en' => 'Giza', 'name_ar' => 'الجيزة', 'shipping_cost' => 45.00],
            ['name_en' => 'Alexandria', 'name_ar' => 'الإسكندرية', 'shipping_cost' => 60.00],
            ['name_en' => 'Qalyubia', 'name_ar' => 'القليوبية', 'shipping_cost' => 60.00],
            ['name_en' => 'Sharqia', 'name_ar' => 'الشرقية', 'shipping_cost' => 65.00],
            ['name_en' => 'Other', 'name_ar' => 'مناطق أخرى', 'shipping_cost' => 75.00],
        ];

        foreach ($governorates as $index => $gov) {
            DB::table('governorates')->insert([
                'name_en' => $gov['name_en'],
                'name_ar' => $gov['name_ar'],
                'shipping_cost' => $gov['shipping_cost'],
                'is_active' => true,
                'sort_order' => $index + 1,
            ]);
        }
    }
}
