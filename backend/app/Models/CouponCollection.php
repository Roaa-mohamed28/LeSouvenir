<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * CouponCollection — Pivot (coupon_collections): نطاق الكوبون على المجموعات.
 * مفتاح مركّب (coupon_id, collection_id) — بلا id وبدون timestamps.
 */
class CouponCollection extends Pivot
{
    /** جدول صريح — AsPivot::getTable() يوحّد الاسم تلقائيًا (Str::singular) */
    protected $table = 'coupon_collections';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'coupon_id',
        'collection_id',
    ];
}
