<?php

namespace App\Policies;

use App\Models\RegistroGps;
use App\Models\User;

class RegistroGpsPolicy
{
    public function viewAny(User $user): bool
    {
        // El auditor consulta en solo lectura (tablero historico); create sigue denegado para el.
        return $user->isAdmin() || $user->isSupervisor() || $user->isTecnico() || $user->isAuditor();
    }

    public function create(User $user): bool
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
}
