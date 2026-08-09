<?php

namespace App\Policies;

use App\Models\User;

/**
 * UserPolicy — المستخدم يرى/يعدّل حسابه فقط؛ الأدمن يدير الكل.
 * (العميل لا يصل لبيانات عميل آخر — IDOR protection.)
 */
class UserPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, User $target): bool
    {
        return $user->id === $target->id;
    }

    public function update(User $user, User $target): bool
    {
        return $user->id === $target->id;
    }
}
