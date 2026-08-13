<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Review — تقييمات العملاء.
 *
 * ⚠️ الأمان: product_id وuser_id (Ownership) وstatus (Moderation) خارج $fillable —
 * تُضبط داخل تدفق الإنشاء/الموافقة المخصص (لا يختار العميل حالته ولا ينتحل منتجًا/مستخدمًا).
 */
class Review extends Model
{
    protected $fillable = [
        'author_name',
        'rating',
        'body',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
