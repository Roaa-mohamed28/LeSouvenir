<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * CouponProduct — Pivot (coupon_products): نطاق الكوبون على المنتجات.
 * مفتاح مركّب (coupon_id, product_id) — بلا id وبدون timestamps.
 */
class CouponProduct extends Pivot
{
    /** جدول صريح — AsPivot::getTable() يوحّد الاسم تلقائيًا (Str::singular) */
    protected $table = 'coupon_products';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'coupon_id',
        'product_id',
    ];
}
