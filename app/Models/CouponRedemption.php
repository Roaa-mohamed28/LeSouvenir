<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * CouponRedemption — سجل استهلاك الكوبون (التصميم §2.2).
 *
 * ⚠️ الأمان: كل الأعمدة (coupon_id, order_id, user_id, amount_applied, used_at)
 * تُضبط حصريًا داخل معاملة الـCheckout — $fillable فارغ عمدًا.
 * الـServices تستخدم forceFill()/إسنادًا مباشرًا (الموقع المقصود).
 */
class CouponRedemption extends Model
{
    public $timestamps = false;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'amount_applied' => 'decimal:2',
            'used_at' => 'datetime',
        ];
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
