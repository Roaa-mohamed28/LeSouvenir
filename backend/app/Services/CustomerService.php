<?php

namespace App\Services;

use App\Exceptions\Domain\DomainException;
use App\Models\User;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * CustomerService — عملاء المتجر (صفحة AdminCustomers) + طلبات العميل.
 *
 * حدود صارمة:
 * - لا مصادقة هنا (Auth/Sanctum لاحقًا) — الاستعلامات فقط.
 * - لا إنشاء حسابات هنا (تسجيل العملاء = مرحلة Auth).
 * - لا Authorization — صفحة الأدمن تحميها Policies لاحقًا؛ الـService يستعلم فقط.
 */
class CustomerService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly OrderRepositoryInterface $orders,
    ) {
    }

    /** قائمة عملاء الأدمن (role=customer فقط + بحث name/email/phone). */
    public function paginate(?string $search, int $perPage = 20): LengthAwarePaginator
    {
        return $this->users->paginateCustomers($search, $perPage);
    }

    public function countCustomers(): int
    {
        return $this->users->countCustomers();
    }

    public function find(int $userId): ?User
    {
        return $this->users->find($userId);
    }

    /** طلبات عميل محدد — userId من السياق المصادق عليه فقط. */
    public function orders(int $userId, int $perPage = 20): LengthAwarePaginator
    {
        return $this->orders->paginateByUser($userId, $perPage);
    }

    /**
     * تحديث بيانات ملف العميل — userId من السياق المصادق عليه فقط.
     * الحقول المسموحة: name/phone/email (لا role، لا كلمة مرور، لا ownership).
     */
    public function updateProfile(int $userId, array $data): User
    {
        return DB::transaction(function () use ($userId, $data) {
            $user = $this->find($userId);
            if (! $user) {
                throw new DomainException('User not found.');
            }

            $clean = [];
            foreach (['name', 'phone', 'email'] as $field) {
                if (array_key_exists($field, $data)) {
                    $clean[$field] = trim((string) $data[$field]);
                }
            }

            if (isset($clean['email'])) {
                $existing = $this->users->findByEmail($clean['email']);
                if ($existing && $existing->id !== $userId) {
                    throw new DomainException('This email is already in use.');
                }
            }

            $user->fill($clean);
            $user->save();

            return $user->fresh();
        });
    }
}
