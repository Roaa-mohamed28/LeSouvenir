<?php

namespace App\Exceptions\Domain;

use RuntimeException;

/**
 * DomainException — أساس كل استثناءات منطق الأعمال في طبقة الـServices.
 *
 * فصل استثناءات الـDomain عن استثناءات Laravel/HTTP يسمح للـControllers
 * لاحقًا بترجمة كل نوع لاستجابة مناسبة (4xx) دون كشف تفاصيل داخلية.
 */
class DomainException extends RuntimeException
{
}
