<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * UserResource — بيانات المستخدم الآمنة فقط.
 * 🚫 لا password_hash ولا remember_token (مخفية في الـModel أصلاً) — لا بيانات حساسة.
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            // إحصاءات الطلبات — للأدمن فقط (صفحة AdminCustomers)
            'orders_count' => $this->when($request->user()?->isAdmin() && isset($this->orders_count), fn () => (int) $this->orders_count),
            'total_spent' => $this->when($request->user()?->isAdmin() && isset($this->total_spent), fn () => (float) ($this->total_spent ?? 0)),
        ];
    }
}
