<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Payment — سجلات الدفع (التصميم §2.2).
 *
 * ⚠️ الأمان: كل الحقول عدا method تُضبط خادميًا داخل معاملة الـCheckout أو
 * دورة التحقق/الـWebhook — خارج $fillable عمدًا:
 *   order_id, amount (مالية), status, proof_path (ملف), reference, idempotency_key,
 *   verified_by, verified_at, paid_at (Audit).
 */
class Payment extends Model
{
    protected $fillable = [
        'method',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
