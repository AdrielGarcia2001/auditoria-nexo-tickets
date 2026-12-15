<?php

namespace App\Policies;

use App\Models\TicketFoto;
use App\Models\User;

class TicketFotoPolicy
{
    /**
     * Eliminar una foto ya subida.
     * - Admin y supervisor conservan el control: pueden eliminar incluso con
     *   el ticket cerrado o la documentacion COMPLETA (el supervisor, dentro
     *   de su alcance territorial via TicketPolicy::view).
     * - El tecnico autor solo si sigue asignado, el ticket no esta cerrado y
     *   la documentacion no esta COMPLETA.
     * Toda eliminacion queda auditada en el historial (foto_eliminada).
     */
    public function deletePhoto(User $user, TicketFoto $foto): bool
    {
        $ticket = $foto->ticket;
        if (! $ticket) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isSupervisor()) {
            return $user->can('view', $ticket);
        }

        if (! $user->isTecnico() || (int) $foto->user_id !== (int) $user->id) {
            return false;
        }

        if ($ticket->esCerrado() || $ticket->esDocumentacionCompleta()) {
            return false;
        }

        return $ticket->tecnicos()->whereKey($user->id)->exists();
    }
}
