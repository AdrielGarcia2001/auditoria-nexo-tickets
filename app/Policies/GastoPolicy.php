<?php

namespace App\Policies;

use App\Models\User;

class GastoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }
}
