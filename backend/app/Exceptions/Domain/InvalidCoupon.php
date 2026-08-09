<?php

namespace App\Exceptions\Domain;

/**
 * InvalidCoupon — كود الخصم غير صالح/منتهي/خارج النطاق/بلغ الحد الأقصى.
 * يُرمى من الـCheckout (داخل المعاملة) ومن تحقق الـCouponService.
 */
class InvalidCoupon extends DomainException
{
}
