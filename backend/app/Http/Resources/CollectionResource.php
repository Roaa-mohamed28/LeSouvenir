<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CollectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type,
            'description' => $this->description,
            'image' => $this->image,
            'accent' => $this->accent,
            'is_visible' => $this->is_visible,
            'display_order' => $this->display_order,
            'products' => $this->when($this->relationLoaded('products'), fn () => $this->products->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'price' => $p->price,
                'image' => $p->image,
            ])),
        ];
    }
}
