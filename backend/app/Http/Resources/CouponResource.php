<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * CouponResource — الكوبون.
 * used_count (عداد داخلي) يُكشف للأدمن فقط — لا يُكشف للعملاء (يمنع استغلاله
 * للتنبؤ بحدود الاستخدام/الإساءة).
 */
class CouponResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'type' => $this->type,
            'value' => $this->value,
            'expires_at' => $this->expires_at?->toDateString(),
            'usage_limit' => $this->usage_limit,
            'used_count' => $this->when($request->user()?->isAdmin(), fn () => $this->used_count),
            'min_order' => $this->min_order,
            'applies_to' => $this->applies_to,
            // نطاقات الكوبون (معرفات pivots) — للأدمن فقط: مطلوبة لتعديل نطاق الكوبون من لوحة الأدمن
            'product_ids' => $this->when($request->user()?->isAdmin() && $this->relationLoaded('products'), fn () => $this->products->pluck('id')),
            'collection_ids' => $this->when($request->user()?->isAdmin() && $this->relationLoaded('collections'), fn () => $this->collections->pluck('id')),
            'is_active' => $this->when($request->user()?->isAdmin(), fn () => $this->is_active),
        ];
    }
}
