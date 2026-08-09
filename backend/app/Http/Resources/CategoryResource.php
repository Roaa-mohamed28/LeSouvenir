<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'copy' => $this->copy,
            'image' => $this->image,
            'is_archived' => $this->is_archived,
            'display_order' => $this->display_order,
        ];
    }
}
