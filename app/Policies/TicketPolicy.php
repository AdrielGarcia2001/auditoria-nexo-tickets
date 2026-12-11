<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor() || $user->isTecnico();
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTecnico()) {
            return $ticket->tecnicos()->whereKey($user->id)->exists();
        }

        if ($user->isSupervisor()) {
            $zonaId = $ticket->sitio?->zona_id;

            return $zonaId !== null && in_array($zonaId, $user->zonaIds(), true);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $this->gestionar($user, $ticket);
    }

    public function resolve(User $user, Ticket $ticket): bool
    {
        return $this->gestionar($user, $ticket);
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $this->gestionar($user, $ticket);
    }

    public function registerConsumible(User $user, Ticket $ticket): bool
    {
        return $this->gestionar($user, $ticket);
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }

    public function uploadPhoto(User $user, Ticket $ticket): bool
    {
        return $user->isTecnico() && $ticket->tecnicos()->whereKey($user->id)->exists();
    }

    public function close(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function reopen(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function export(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor();
    }

    private function gestionar(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isSupervisor()) {
            return $this->view($user, $ticket);
        }

        return false;
    }
}
