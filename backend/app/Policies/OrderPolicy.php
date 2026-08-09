<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * OrderPolicy — ملكية الطلبات (IDOR protection) + إدارة الأدمن.
 * القاعدة: العميل يرى طلبه فقط؛ الأدمن يدير الكل.
 */
class OrderPolicy
{
    /** الأدمن يمر لكل الصلاحيات. */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    /** العميل يرى طلبه فقط (أو أي طلب ضيف بلا مالك — لا يُعرض لعملاء). */
    public function view(User $user, Order $order): bool
    {
        return $order->user_id !== null && $user->id === $order->user_id;
    }

    /** قائمة الطلبات: الأدمن فقط عبر endpoint الأدمن. */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /** تغيير حالة الطلب: أدمن فقط. */
    public function update(User $user, Order $order): bool
    {
        return $user->isAdmin();
    }
}
