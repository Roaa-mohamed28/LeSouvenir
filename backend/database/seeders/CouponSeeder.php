<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * CouponSeeder — كوبونات العرض من src/data/catalog.ts (seedDiscounts — بيانات
 * ثابتة واضحة في الكتالوج، تحويل ميكانيكي). مطلوبة ليعمل تدفق الخصم في
 * الـCheckout ولوحة الأدمن من أول تشغيل.
 */
class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $giftEditId = DB::table('collections')->where('slug', 'gift-edit')->value('id');

        $coupons = [
            [
                'code' => 'WELCOME10',
                'type' => 'percentage',
                'value' => 10.00,
                'expires_at' => '2026-12-31',
                'usage_limit' => 200,
                'used_count' => 43,
                'min_order' => null,
                'applies_to' => 'all',
                'is_active' => true,
                'collection_slugs' => [],
            ],
            [
                'code' => 'GIFT15',
                'type' => 'percentage',
                'value' => 15.00,
                'expires_at' => '2026-09-30',
                'usage_limit' => 100,
                'used_count' => 12,
                'min_order' => 150.00,
                'applies_to' => 'collections',
                'is_active' => true,
                'collection_slugs' => ['gift-edit'],
            ],
        ];

        foreach ($coupons as $coupon) {
            $collectionSlugs = $coupon['collection_slugs'];
            unset($coupon['collection_slugs']);

            $couponId = DB::table('coupons')->insertGetId(array_merge($coupon, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            foreach ($collectionSlugs as $slug) {
                if ($slug === 'gift-edit' && $giftEditId !== null) {
                    DB::table('coupon_collections')->insert([
                        'coupon_id' => $couponId,
                        'collection_id' => $giftEditId,
                    ]);
                }
            }
        }
    }
}
