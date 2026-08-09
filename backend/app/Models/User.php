<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * User — العملاء والأدمن (جدول users، التصميم §2.2).
 *
 * ⚠️ الأمان (متطلبات المرحلة غير القابلة للتفاوض):
 * - $fillable صريح: name/email/phone فقط — لا role، لا password_hash، لا email_verified_at،
 *   لا remember_token. أي من هذه الحقول يُضبط حصريًا داخل الكود المقصود
 *   (التسجيل، الـSeeders، Flow التحقق) وليس عبر أي Mass Assignment.
 * - password_hash مُهشّش تلقائيًا عبر cast 'hashed' عند أي إسناد مباشر — لا نص صريح أبدًا.
 * - الحقول الحساسة الحقيقية فقط مخفية عند serialization: password_hash وremember_token.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_hash' => 'hashed', // أي إسناد مباشر يُهشّش تلقائيًا — لا نص صريح
        ];
    }

    /**
     * عمود كلمة المرور للـAuth (Laravel يتوقع 'password' افتراضيًا — نوجّهه لـ password_hash).
     */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    /**
     * الدور من التصميم: role ENUM('customer','admin') — تُنفَّذ الصلاحيات عبر Policies لاحقًا.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlistProducts()
    {
        return $this->belongsToMany(Product::class, 'wishlist_items')
            ->using(WishlistItem::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'created_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function verifiedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'verified_by');
    }
}
