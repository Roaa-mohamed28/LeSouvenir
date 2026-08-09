<?php

namespace App\Policies;

use App\Models\Faq;
use App\Models\User;

class FaqPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Faq $faq): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Faq $faq): bool
    {
        return $user->isAdmin();
    }
}
