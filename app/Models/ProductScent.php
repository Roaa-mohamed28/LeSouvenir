<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * ProductScent — Pivot (product_scents): العطور المتاحة لكل منتج.
 * مفتاح مركّب (product_id, scent_id) — بلا id وبدون timestamps.
 */
class ProductScent extends Pivot
{
    /** جدول صريح — AsPivot::getTable() يوحّد الاسم تلقائيًا (Str::singular) */
    protected $table = 'product_scents';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'scent_id',
        'price_adjustment',
        'is_available',
        'image',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'price_adjustment' => 'decimal:2',
            'is_available' => 'boolean',
            'display_order' => 'integer',
        ];
    }
}
