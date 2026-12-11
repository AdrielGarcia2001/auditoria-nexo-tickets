<?php

namespace App\Policies;

use App\Models\User;

class ArticuloInventarioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }

    public function createArticulo(User $user): bool
    {
        return $this->create($user);
    }
}
