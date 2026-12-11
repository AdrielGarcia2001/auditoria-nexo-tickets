<?php

namespace App\Notifications;

use App\Models\AuditoriaTrabajo;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Notificacion (solo base de datos) al supervisor de la zona del ticket
 * cuando una auditoria registra observaciones. No modifica el ticket:
 * la decision sobre que hacer queda en el supervisor.
 */
class ObservacionTicketAuditoria extends Notification
{
    use Queueable;

    public function __construct(public AuditoriaTrabajo $auditoria)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'auditoria_id' => $this->auditoria->id,
            'ticket_id' => $this->auditoria->ticket_id,
            'numero_orden' => $this->auditoria->ticket?->numero_orden,
            'auditor_id' => $this->auditoria->auditor_id,
            'auditor_nombre' => $this->auditoria->auditor?->name,
            'resultado' => $this->auditoria->resultado,
            'resumen' => Str::limit((string) $this->auditoria->observaciones, 160),
            'fecha' => $this->auditoria->created_at?->toIso8601String(),
        ];
    }
}
