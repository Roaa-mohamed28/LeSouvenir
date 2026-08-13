<?php

namespace App\Policies;

use App\Models\Setting;
use App\Models\User;

/**
 * SettingPolicy — إعدادات المتجر: أدمن فقط.
 * (القراءة العامة للمتجر تتم عبر StoreController العام — لا تمر هنا.)
 */
class SettingPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user): bool
    {
        return $user->isAdmin();
    }
}
