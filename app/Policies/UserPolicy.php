<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $objetivo): bool
    {
        return $user->isAdmin() || $user->id === $objetivo->id;
    }

    public function alternarActivo(User $user): bool
    {
        return $user->isAdmin();
    }

    public function zonas(User $user): bool
    {
        return $user->isAdmin();
    }

    public function viewUser(User $user, User $objetivo): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTecnico()) {
            return $user->id === $objetivo->id;
        }

        if ($user->isSupervisor()) {
            return in_array($objetivo->id, $user->tecnicoIds(), true);
        }

        return false;
    }
}
