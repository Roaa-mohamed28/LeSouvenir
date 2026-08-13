<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * WishlistItem — Pivot (wishlist_items): قائمة أمنيات المستخدم.
 * مفتاح مركّب (user_id, product_id) — بلا id؛ created_at يديره الـDB افتراضيًا.
 *
 * ⚠️ user_id خارج $fillable — يُضبط دائمًا من المستخدم المصادق عليه (Ownership).
 */
class WishlistItem extends Pivot
{
    /** جدول صريح — AsPivot::getTable() يوحّد الاسم تلقائيًا (Str::singular) */
    protected $table = 'wishlist_items';

    public $incrementing = false;

    public const UPDATED_AT = null;

    protected $fillable = [
        'product_id',
    ];
}
