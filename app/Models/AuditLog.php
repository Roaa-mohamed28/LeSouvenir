<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AuditLog — سجل التدقيق (الجدول بلا عمود updated_at — التصميم §2.2/§10).
 *
 * ⚠️ الأمان: كل الأعمدة (actor_id, actor_role, action, entity_type, entity_id,
 * before_data, after_data, ip_address, user_agent) تُضبط حصريًا من كود النظام
 * داخل نفس معاملة العملية الحساسة — $fillable فارغ عمدًا (لا Mass Assignment أبدًا).
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'before_data' => 'array',
            'after_data' => 'array',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
