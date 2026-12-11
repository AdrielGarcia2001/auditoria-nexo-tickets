<?php

namespace App\Policies;

use App\Models\User;

class GpsPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor() || $user->isTecnico();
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

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor() || $user->isTecnico();
    }
}
