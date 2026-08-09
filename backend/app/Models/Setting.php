<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Setting — إعدادات المتجر Key-Value (الجدول بلا عمود created_at — التصميم §2.2).
 * updated_at يديره الـDB تلقائيًا (CURRENT_TIMESTAMP ON UPDATE).
 */
class Setting extends Model
{
    public const CREATED_AT = null;

    /** المفتاح الأساسي نصي (key) وليس id — مطابق للـMigration (التصميم §2.2). */
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $fillable = [
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
