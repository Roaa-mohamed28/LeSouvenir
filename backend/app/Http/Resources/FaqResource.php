<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FaqResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title_en' => $this->title_en,
            'title_ar' => $this->title_ar,
            'steps_en' => $this->steps_en,
            'steps_ar' => $this->steps_ar,
            'icon' => $this->icon,
            'display_order' => $this->display_order,
            'is_visible' => $this->when($request->user()?->isAdmin(), fn () => $this->is_visible),
        ];
    }
}
