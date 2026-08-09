<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Order — الطلبات (التصميم §2.2 + §3).
 *
 * ⚠️ الأمان: الحقول المالية والمملوكة والمولّدة خادميًا خارج $fillable عمدًا:
 *   order_number, user_id, status, payment_status, subtotal, discount_amount,
 *   shipping_cost, total, coupon_id, placed_at — كلها تُضبط حصريًا داخل معاملة
 *   الـCheckout (إعادة حساب خادمية، لا ثقة بأرقام العميل — التصميم §3.3).
 * المسموح بالـMass Assignment هو فقط بيانات Snapshot التي يقدّمها العميل.
 */
class Order extends Model
{
    protected $fillable = [
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_secondary_phone',
        'governorate_name',
        'city',
        'district',
        'street_address',
        'notes',
        'payment_method',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'placed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function redemption(): HasOne
    {
        return $this->hasOne(CouponRedemption::class);
    }
}
