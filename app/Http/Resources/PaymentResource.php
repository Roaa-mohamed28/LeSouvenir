<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * PaymentResource — سجل دفع.
 * proof_path يُكشف كمسار تخزين خاص فقط (لا يُقدَّم كـURL عام) — الوصول الفعلي
 * للملف عبر endpoint محمي (admin) يبثّه من Storage. لا يُكشف أي reference/idempotency
 * ماعدا للأدمن عند الحاجة (تجنبًا لتسريب بيانات بوابة الدفع).
 */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'method' => $this->method,
            'amount' => $this->amount,
            'status' => $this->status,
            'proof_path' => $this->when($request->user()?->isAdmin() || $this->isMine($request), fn () => $this->proof_path),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    private function isMine(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->order?->user_id === $user->id;
    }
}
