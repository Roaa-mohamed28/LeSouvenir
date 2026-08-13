<?php

namespace App\Exceptions\Domain;

/**
 * InvalidOrderTransition — انتقال حالة طلب غير مسموح (مثلًا shipped → pending
 * أو أي تغيير بعد delivered/cancelled). الانتقالات تُعرَّف خادميًا فقط.
 */
class InvalidOrderTransition extends DomainException
{
}
