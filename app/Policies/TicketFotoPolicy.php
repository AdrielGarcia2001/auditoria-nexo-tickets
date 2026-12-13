<?php

namespace App\Policies;

use App\Models\TicketFoto;
use App\Models\User;

class TicketFotoPolicy
{
    /**
     * Eliminar una foto ya subida: solo el tecnico autor, asignado
     * actualmente al ticket, con el ticket no cerrado y la documentacion
     * no marcada COMPLETA (primero el supervisor la devuelve a PENDIENTE).
     */
    public function deletePhoto(User $user, TicketFoto $foto): bool
    {
        if ($user->isAdmin()) {
            $ticket = $foto->ticket;
            return $ticket && ! $ticket->esCerrado() && ! $ticket->esDocumentacionCompleta();
        }

        if (! $user->isTecnico() || (int) $foto->user_id !== (int) $user->id) {
            return false;
        }

        $ticket = $foto->ticket;
        if (! $ticket || $ticket->esCerrado() || $ticket->esDocumentacionCompleta()) {
            return false;
        }

        return $ticket->tecnicos()->whereKey($user->id)->exists();
    }
}
