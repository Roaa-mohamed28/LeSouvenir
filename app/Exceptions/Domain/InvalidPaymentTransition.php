<?php

namespace App\Exceptions\Domain;

/**
 * InvalidPaymentTransition — انتقال حالة دفع غير مسموح
 * (مثلًا verified → failed أو تغيير بعد refunded). يُعرَّف خادميًا فقط.
 */
class InvalidPaymentTransition extends DomainException
{
}
