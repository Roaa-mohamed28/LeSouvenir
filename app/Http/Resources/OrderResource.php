<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * OrderResource — الطلب كاملًا من الـSnapshots المخزنة (لا إعادة حساب أسعار اليوم).
 * لا يُكشف coupon_id/redemption لأغراض داخلية ماعدا للأدمن عند الحاجة.
 */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => $this->status,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'subtotal' => $this->subtotal,
            'discount_amount' => $this->discount_amount,
            'shipping_cost' => $this->shipping_cost,
            'total' => $this->total,
            'placed_at' => $this->placed_at?->toIso8601String(),

            // Snapshots العميل
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'customer_phone' => $this->customer_phone,
            'customer_secondary_phone' => $this->customer_secondary_phone,
            'governorate_name' => $this->governorate_name,
            'city' => $this->city,
            'district' => $this->district,
            'street_address' => $this->street_address,
            'notes' => $this->notes,

            'items' => $this->whenLoaded('items', fn () => OrderItemResource::collection($this->items)),
            'payments' => $this->whenLoaded('payments', fn () => PaymentResource::collection($this->payments)),
            'coupon' => $this->whenLoaded('coupon', fn () => $this->coupon ? [
                'code' => $this->coupon->code,
                'type' => $this->coupon->type,
                'value' => $this->coupon->value,
            ] : null),
        ];
    }
}
