<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_name' => $this->whenLoaded('product', fn () => $this->product->name),
            'author_name' => $this->author_name,
            'rating' => $this->rating,
            'body' => $this->body,
            'status' => $this->when($request->user()?->isAdmin(), fn () => $this->status),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
