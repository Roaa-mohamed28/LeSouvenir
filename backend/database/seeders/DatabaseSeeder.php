<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * البيانات المرجعية الثابتة فقط (تصميم DATABASE_DESIGN.md).
     * المنتجات/الطلبات/الكوبونات/الملاحظات التجريبية لا تُزرع — انظر DATABASE_IMPLEMENTATION_REPORT.md
     * (قرارات Business Logic معلّقة: عمود badge غير موجود في التصميم، إلخ).
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            GovernorateSeeder::class,
            SettingsSeeder::class,
            CategorySeeder::class,
            CollectionSeeder::class,
            ScentSeeder::class,
            FaqSeeder::class,
            // المنتجات بعد الفئات/العطور/المجموعات (تحتاج معرّفاتها للـPivots)
            ProductSeeder::class,
            // كوبونات العرض الثابتة في الكتالوج (بعد المجموعات للـPivot)
            CouponSeeder::class,
        ]);
    }
}
