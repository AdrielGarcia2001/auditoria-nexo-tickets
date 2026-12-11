<?php

namespace App\Policies;

use App\Models\Sitio;
use App\Models\User;

class SitioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }

    public function view(User $user, Sitio $sitio): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isSupervisor()) {
            $zonaId = $sitio->zona_id;

            return $zonaId !== null && in_array($zonaId, $user->zonaIds(), true);
        }

        return false;
    }

    public function update(User $user, Sitio $sitio): bool
    {
        return $this->view($user, $sitio);
    }
}
