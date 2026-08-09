<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * ProductPolicy — إدارة المنتجات: أدمن فقط.
 * (العرض عام عبر endpoints عامة — لا يمر عبر هذه الـPolicy.)
 */
class ProductPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }

    public function applyDiscount(User $user): bool
    {
        return $user->isAdmin();
    }
}
