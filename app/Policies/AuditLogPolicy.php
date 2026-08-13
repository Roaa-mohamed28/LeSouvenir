<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

/**
 * AuditLogPolicy — سجل التدقيق: قراءة أدمن فقط.
 * لا توجد صلاحية كتابة عبر الـAPI — AuditLogService هو الكاتب الوحيد من كود النظام.
 */
class AuditLogPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, AuditLog $log): bool
    {
        return $user->isAdmin();
    }
}
