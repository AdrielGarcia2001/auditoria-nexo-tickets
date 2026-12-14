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

    public function reactivar(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Solo admin, y nunca sobre la propia cuenta (la baja/eliminacion es de terceros). */
    public function eliminar(User $user, User $objetivo): bool
    {
        return $user->isAdmin() && $user->id !== $objetivo->id;
    }

    public function desactivar(User $user): bool
    {
        return $user->isAdmin();
    }

    public function activar(User $user): bool
    {
        return $user->isAdmin();
    }

    public function darBaja(User $user): bool
    {
        return $user->isAdmin();
    }

    public function reincorporar(User $user): bool
    {
        return $user->isAdmin();
    }

    public function invitar(User $user): bool
    {
        return $user->isAdmin();
    }

    public function reenviarInvitacion(User $user): bool
    {
        return $user->isAdmin();
    }

    public function revocarInvitacion(User $user): bool
    {
        return $user->isAdmin();
    }

    public function verEstadoInvitacion(User $user): bool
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
