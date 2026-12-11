<?php

namespace App\Policies;

use App\Models\ImportacionExcel;
use App\Models\User;

class ImportacionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }

    public function import(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, ImportacionExcel $importacion): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isSupervisor()) {
            return $importacion->usuario_id === $user->id;
        }

        return false;
    }
}
