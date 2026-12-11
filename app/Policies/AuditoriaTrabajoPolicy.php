<?php

namespace App\Policies;

use App\Models\AuditoriaTrabajo;
use App\Models\User;

class AuditoriaTrabajoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isAuditor();
    }

    public function view(User $user, AuditoriaTrabajo $auditoria): bool
    {
        if ($user->isAdmin() || $user->isAuditor()) {
            return true;
        }

        if ($user->isSupervisor() && $auditoria->ticket) {
            return app(TicketPolicy::class)->view($user, $auditoria->ticket);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAuditor();
    }

    /** Las auditorias son inmutables: nadie las edita. */
    public function update(User $user, AuditoriaTrabajo $auditoria): bool
    {
        return false;
    }

    /** Las auditorias son inmutables: nadie las elimina. */
    public function delete(User $user, AuditoriaTrabajo $auditoria): bool
    {
        return false;
    }
}
