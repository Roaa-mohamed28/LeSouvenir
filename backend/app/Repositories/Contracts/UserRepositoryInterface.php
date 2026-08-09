<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Models\User;

/**
 * UserRepositoryInterface — وصول للبيانات فقط.
 * المصادقة الفعلية = آلية Laravel Auth (getAuthPassword في الـModel)؛ هنا الاستعلامات فقط.
 */
interface UserRepositoryInterface
{
    public function find(int $id): ?User;

    /** بحث تسجيل الدخول (email UNIQUE). */
    public function findByEmail(string $email): ?User;

    /** قائمة العملاء للأدمن (AdminCustomers): role=customer + بحث name/email. */
    public function paginateCustomers(?string $search, int $perPage = 20): LengthAwarePaginator;

    public function countCustomers(): int;
}
