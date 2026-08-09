<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Models\Coupon;

/**
 * CouponRepositoryInterface — وصول للبيانات فقط.
 * تحقق الصلاحية الكامل (انتهاء/حد أدنى/نطاق) = Service الـCheckout لاحقًا (التصميم §3.2).
 */
interface CouponRepositoryInterface
{
    public function find(int $id): ?Coupon;

    public function findByCode(string $code): ?Coupon;

    /**
     * استعلام الـCheckout الأساسي (التصميم §7.2: WHERE code = ? AND is_active = 1)
     * مع نطاقات الكوبون (products/collections) وقفل الصف FOR UPDATE داخل المعاملة.
     */
    public function findActiveByCodeForUpdate(string $code): ?Coupon;

    /**
     * استهلاك ذرّي مشروط (التصميم §5):
     * UPDATE coupons SET used_count = used_count + 1
     *   WHERE id = ? AND (usage_limit IS NULL OR used_count < usage_limit)
     * يعيد true إذا أُثر صف واحد (متاح)، false إذا انتهى الحد (يُفشل الـCheckout).
     */
    public function incrementUsedCount(int $couponId): bool;

    /** قائمة أدمن الكوبونات (AdminDiscounts) مع بحث بالكود. */
    public function paginateAdmin(?string $search, int $perPage = 20): LengthAwarePaginator;
}
