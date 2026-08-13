<?php

namespace App\Repositories;

use App\Models\Coupon;
use App\Repositories\Contracts\CouponRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * CouponRepository — Data Access فقط.
 * incrementUsedCount ينفّذ التحديث الذرّي المشروط الذي حدده التصميم §5؛
 * قرار الرد على الفشل (ROLLBACK/رسالة) = Service الـCheckout.
 */
class CouponRepository implements CouponRepositoryInterface
{
    public function find(int $id): ?Coupon
    {
        return Coupon::find($id);
    }

    public function findByCode(string $code): ?Coupon
    {
        return Coupon::where('code', $code)->first();
    }

    public function findActiveByCodeForUpdate(string $code): ?Coupon
    {
        return Coupon::where('code', $code)
            ->where('is_active', true)
            ->with(['products', 'collections'])
            ->lockForUpdate()
            ->first();
    }

    public function incrementUsedCount(int $couponId): bool
    {
        // Atomic compare-and-set: زيادة ذرّية مشروطة على مستوى الـDB (يمنع تجاوز usage_limit)
        $affected = Coupon::where('id', $couponId)
            ->where(function ($query) {
                $query->whereNull('usage_limit')
                    ->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->increment('used_count');

        return $affected > 0;
    }

    public function paginateAdmin(?string $search, int $perPage = 20): LengthAwarePaginator
    {
        return Coupon::query()
            ->with(['products', 'collections']) // نطاقات الكوبون لعرض/تعديل لوحة الأدمن
            ->when($search !== null && $search !== '', function ($query) use ($search) {
                $query->where('code', 'like', '%'.$search.'%');
            })
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
