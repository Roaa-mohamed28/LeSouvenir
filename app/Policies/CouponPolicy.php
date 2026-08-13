<?php

namespace App\Policies;

use App\Models\Coupon;
use App\Models\User;

/**
 * CouponPolicy — إدارة الكوبونات: أدمن فقط (AdminDiscounts).
 */
class CouponPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Coupon $coupon): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Coupon $coupon): bool
    {
        return $user->isAdmin();
    }
}
