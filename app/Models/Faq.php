<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $fillable = [
        'title_en',
        'title_ar',
        'steps_en',
        'steps_ar',
        'icon',
        'display_order',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'steps_en' => 'array',
            'steps_ar' => 'array',
            'display_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }
}
