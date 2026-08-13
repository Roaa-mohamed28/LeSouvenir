<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * ProductCollection — Pivot (product_collection): المنتجات داخل المجموعات.
 * مفتاح مركّب (product_id, collection_id) — بلا id وبدون timestamps.
 */
class ProductCollection extends Pivot
{
    /** جدول صريح — AsPivot::getTable() يوحّد الاسم تلقائيًا (Str::singular) */
    protected $table = 'product_collection';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'collection_id',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
        ];
    }
}
