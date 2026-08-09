<?php

namespace App\Support;

/**
 * Money — حسابات نقدية دقيقة بالـ"قروش" (integer cents).
 *
 * لماذا؟ الأسعار تُخزَّن DECIMAL(10,2) في الـDB (التصميم §8 — لا FLOAT/DOUBLE أبدًا).
 * لإبقاء الحسابات خادمية دقيقة نعمل داخليًا بعدد صحيح من القروش (لا أخطاء عائمة)،
 * ونحوّل النتيجة إلى DECIMAL string عند الكتابة للـDB.
 *
 * التقريب: PHP_ROUND_HALF_UP (الافتراضي لـ round) — مطابق للتصميم §3.3.
 */
final class Money
{
    private function __construct()
    {
    }

    /** تحويل مبلغ (string من الـDB أو float/عدد) إلى قروش صحيحة. */
    public static function toCents(int|float|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /** تحويل قروش إلى سلسلة DECIMAL(10,2) للكتابة للـDB. */
    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * خصم نسبة مئوية: round(subtotal × value / 100, 2, PHP_ROUND_HALF_UP) — التصميم §3.3.
     * تُحسب بالقروش: subtotalCents × value / 100 ثم تقريب نصف-لأعلى.
     */
    public static function percentDiscount(int $subtotalCents, int|float|string $percent): int
    {
        return (int) round($subtotalCents * ((float) $percent) / 100);
    }

    /** خصم ثابت: min(value, subtotal) — لا يتجاوز قيمة الطلب (التصميم §3.3). */
    public static function fixedDiscount(int $subtotalCents, int|float|string $value): int
    {
        return min($subtotalCents, self::toCents($value));
    }
}
