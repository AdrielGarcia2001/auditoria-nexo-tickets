<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isSupervisor() || $user->isTecnico() || $user->isAuditor();
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin() || $user->isAuditor()) {
            // Auditor: lectura global del ambito actual (Formosa).
            // Preparado para acotar por provincia en el futuro si se decide.
            return true;
        }

        if ($user->isTecnico()) {
            return $ticket->tecnicos()->whereKey($user->id)->exists();
        }

        if ($user->isSupervisor()) {
            // Criterio territorial por provincia (no por zona del sitio),
            // sin excepcion por creador/importador: misma regla que scopePorRol.
            return $ticket->provincia_codigo !== null
                && in_array(strtoupper(trim((string) $ticket->provincia_codigo)), $user->provinciasAutorizadas(), true);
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
        // El Auditor es de solo lectura operativa: no comenta tickets.
        if ($user->isAuditor()) {
            return false;
        }

        return $this->view($user, $ticket);
    }

    public function viewAuditorias(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin() || $user->isAuditor()) {
            return true;
        }

        return $user->isSupervisor() && $this->view($user, $ticket);
    }

    public function createAuditoria(User $user, Ticket $ticket): bool
    {
        return $user->isAuditor() && $this->view($user, $ticket);
    }

    /**
     * Marcar la documentacion fotografica: SOLO el supervisor del ticket.
     * El administrador no la marca en lugar del supervisor; tecnico y
     * auditor tampoco (el auditor solo consulta).
     */
    public function markDocumentation(User $user, Ticket $ticket): bool
    {
        return $user->isSupervisor() && $this->view($user, $ticket);
    }

    public function uploadPhoto(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() || ($user->isTecnico() && $ticket->tecnicos()->whereKey($user->id)->exists());
    }


    public function close(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function reopen(User $user, Ticket $ticket): bool
    {
        // Admin siempre; supervisor solo dentro de su provincia operativa
        // (gestionar delega en view, que ya aplica el alcance provincial).
        return $this->gestionar($user, $ticket);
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
