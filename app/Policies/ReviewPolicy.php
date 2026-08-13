<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

/**
 * ReviewPolicy — إنشاء التقييمات (عملاء) + الاعتدال (أدمن).
 */
class ReviewPolicy
{
    /** الأدمن يمر لكل الصلاحيات. */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    /** أي عميل مصادق يكتب تقييمًا (الـService يمنع التكرار/المنتج غير الموجود). */
    public function create(User $user): bool
    {
        return true;
    }

    /** تغيير حالة الاعتدال: أدمن فقط. */
    public function moderate(User $user, Review $review): bool
    {
        return $user->isAdmin();
    }

    /** حذف تقييم: أدمن فقط (العميل لا يحذف تقييمه في التصميم الحالي). */
    public function delete(User $user, Review $review): bool
    {
        return $user->isAdmin();
    }
}
