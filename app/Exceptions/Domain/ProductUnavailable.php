<?php

namespace App\Exceptions\Domain;

/**
 * ProductUnavailable — المنتج غير موجود أو غير قابل للشراء
 * (محذوف SoftDeletes، أو غير متاح للطلب). يُرمى من الـCheckout.
 */
class ProductUnavailable extends DomainException
{
    public function __construct(string $message = 'One or more products are not available.', ?int $productId = null)
    {
        if ($productId !== null) {
            $message .= " (product id: {$productId})";
        }
        parent::__construct($message);
    }
}
