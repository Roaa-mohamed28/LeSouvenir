<?php

namespace App\Policies;

use App\Models\Governorate;
use App\Models\User;

class GovernoratePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Governorate $governorate): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Governorate $governorate): bool
    {
        return $user->isAdmin();
    }
}
