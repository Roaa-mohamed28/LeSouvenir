<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * الإعدادات الافتراضية — مصدرها seedSettings في src/data/catalog.ts.
 *
 * المفاتيح: contact, payment, homepage, policies, delivery (تصميم §2.2).
 * ملاحظة: governorates خرجت من delivery إلى جدول مستقل (GovernorateSeeder).
 * قيمة delivery تحتوي defaultShippingCost + freeShippingAbove فقط.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'contact' => [
                'phone' => '01012345678',
                'whatsapp' => '01012345678',
                'instagram' => 'lesouvenir',
                'facebook' => 'lesouvenir',
                'tiktok' => 'lesouvenir',
            ],
            'delivery' => [
                'defaultShippingCost' => 65,
                'freeShippingAbove' => 500,
            ],
            'payment' => [
                'visa' => true,
                'instapay' => true,
                'vodafone' => true,
            ],
            'homepage' => [
                'bannerImage' => '',
                'heading' => 'Scent the Moment',
                'description' => 'Handcrafted wax melts, candles, burners, tealights, and gift rituals designed to make your home feel personal, warm, and remembered.',
            ],
            'policies' => [
                'privacy' => 'Le Souvenir respects your privacy. We only collect the information needed to process your order — your name, contact details, and delivery address — and we never sell or share your personal data with third parties. Payment details are handled securely and are never stored on our servers.',
                'refund' => 'Because our products are handcrafted and fragrance-based, opened wax melts and candles cannot be returned for hygiene reasons. If your order arrives damaged or incorrect, contact us within 48 hours with a photo and we will replace it or issue a full refund. Refunds are processed to the original payment method within 5–7 business days.',
                'shipping' => 'Orders are hand-packed within 24–48 hours and delivered across Egypt within 2–5 business days depending on your governorate. A shipping fee is calculated at checkout based on your delivery location. Orders above the free-shipping threshold are delivered free of charge. You will receive a confirmation once your order is shipped.',
                'terms' => 'By placing an order with Le Souvenir you agree to the product care instructions included with your delivery. All prices are listed in EGP-equivalent currency and may change without prior notice. Le Souvenir reserves the right to cancel any order in case of stock unavailability, with a full refund issued.',
            ],
        ];

        foreach ($settings as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => json_encode($value), 'updated_at' => now()]
            );
        }
    }
}
