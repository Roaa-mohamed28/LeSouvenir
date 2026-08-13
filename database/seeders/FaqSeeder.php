<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * الأسئلة الشائعة — مصدرها seedFaqs في src/data/catalog.ts (4 أسئلة).
 * الأيقونات مطابقة لـ ENUM في التصميم (flame/sparkles/help).
 */
class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'title_en' => 'How to Use',
                'title_ar' => 'طريقة الاستخدام',
                'icon' => 'flame',
                'display_order' => 1,
                'steps_en' => [
                    'Place one or two wax melts in the dish of your wax burner.',
                    'Light an unscented tealight underneath it.',
                    'Allow the wax to melt slowly and release its beautiful fragrance.',
                    'Sit back, relax, and enjoy the scent filling your space.',
                    'Once the fragrance fades, allow the wax to cool before removing or changing it.',
                ],
                'steps_ar' => [
                    'ضعي قطعة أو قطعتين من الواكس في طبق مبخرة الشمع.',
                    'ضعي شمعة صغيرة غير معطّرة أسفل المبخرة.',
                    'اتركي الواكس يذوب تدريجيًا لينتشر عطره في المكان.',
                    'استرخي واستمتعي برائحة مميزة تملأ أجواء منزلك. ✨',
                    'عندما تخف الرائحة، اتركي الشمع يبرد قبل إزالته أو تغييره.',
                ],
            ],
            [
                'title_en' => 'How to Clean Your Wax Burner',
                'title_ar' => 'طريقة تغيير الشمع',
                'icon' => 'sparkles',
                'display_order' => 2,
                'steps_en' => [
                    'Allow the wax to melt completely in your wax burner.',
                    'Carefully place a cotton pad onto the melted wax and allow it to absorb the wax.',
                    'Repeat with a clean cotton pad until all the wax has been absorbed.',
                    'Remove and dispose of the used cotton pads.',
                    'Add a new scented wax melt and enjoy your next fragrance experience.',
                ],
                'steps_ar' => [
                    'اتركي الشمع حتى يذوب تمامًا داخل مبخرة الشمع.',
                    'ضعي قطعة قطن برفق على الشمع الذائب حتى تمتصه.',
                    'كرري الخطوة باستخدام قطعة قطن نظيفة حتى يتم امتصاص الشمع بالكامل.',
                    'أزيلي قطع القطن المستخدمة وتخلّصي منها.',
                    'أضيفي قطعة واكس معطّرة جديدة واستمتعي برائحتك المفضلة.',
                ],
            ],
            [
                'title_en' => 'How Long Does Delivery Take?',
                'title_ar' => 'كم تستغرق مدة التوصيل؟',
                'icon' => 'help',
                'display_order' => 3,
                'steps_en' => [
                    'Orders are hand-packed within 24–48 hours of confirmation.',
                    'Delivery across Egypt takes 2–5 business days depending on your governorate.',
                    'You will receive a confirmation message once your order is shipped.',
                    'For Cairo and Giza, most orders arrive within 1–3 business days.',
                ],
                'steps_ar' => [
                    'يتم تجهيز الطلبات يدويًا خلال 24–48 ساعة من تأكيد الطلب.',
                    'يستغرق التوصيل داخل مصر من 2–5 أيام عمل حسب المحافظة.',
                    'ستصلك رسالة تأكيد بمجرد شحن طلبك.',
                    'بالنسبة للقاهرة والجيزة، تصل معظم الطلبات خلال 1–3 أيام عمل.',
                ],
            ],
            [
                'title_en' => 'How Do I Care for My Candles?',
                'title_ar' => 'كيف أعتني بالشموع الخاصة بي؟',
                'icon' => 'flame',
                'display_order' => 4,
                'steps_en' => [
                    'Trim the wick to 5mm before every burn.',
                    'Let the first burn reach a full, even melt pool before extinguishing.',
                    'Keep candles away from drafts, children, pets, and flammable items.',
                    'Never burn for longer than four hours at a time.',
                ],
                'steps_ar' => [
                    'قصّي الفتيل إلى 5 مم قبل كل إشعال.',
                    'اتركي الطبقة الأولى من الشمع تذوب بالكامل قبل إطفاء الشمعة.',
                    'أبعدي الشموع عن التيارات الهوائية والأطفال والحيوانات والمواد القابلة للاشتعال.',
                    'لا تشعلي الشمعة لأكثر من أربع ساعات متواصلة.',
                ],
            ],
        ];

        foreach ($faqs as $faq) {
            DB::table('faqs')->insert([
                'title_en' => $faq['title_en'],
                'title_ar' => $faq['title_ar'],
                'steps_en' => json_encode($faq['steps_en']),
                'steps_ar' => json_encode($faq['steps_ar']),
                'icon' => $faq['icon'],
                'display_order' => $faq['display_order'],
                'is_visible' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
