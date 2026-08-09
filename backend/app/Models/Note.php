<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Note — الملاحظات اللاصقة للأدمن.
 * created_by (Ownership/Audit) خارج $fillable — يُضبط من المستخدم المصادق عليه.
 */
class Note extends Model
{
    protected $fillable = [
        'title',
        'description',
        'color',
        'is_pinned',
        'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_archived' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
