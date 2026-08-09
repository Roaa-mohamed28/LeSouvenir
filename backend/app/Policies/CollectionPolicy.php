<?php

namespace App\Policies;

use App\Models\Collection;
use App\Models\User;

class CollectionPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Collection $collection): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Collection $collection): bool
    {
        return $user->isAdmin();
    }
}
