<?php

namespace App\Exceptions\Domain;

/**
 * InsufficientStock — المخزون غير كافٍ لتنفيذ الطلب.
 * يُرمى من الـCheckout عندما يفشل التحديث الذرّي المشروط للمخزون
 * (stock_quantity < المطلوب) — أي فشل = ROLLBACK كامل للمعاملة.
 */
class InsufficientStock extends DomainException
{
    public function __construct(string $message = 'Insufficient stock for one or more products.', ?int $productId = null)
    {
        if ($productId !== null) {
            $message .= " (product id: {$productId})";
        }
        parent::__construct($message);
    }
}
