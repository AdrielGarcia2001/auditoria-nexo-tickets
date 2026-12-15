<?php

namespace App\Notifications;

use App\Models\AuditoriaTrabajo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Notificacion al supervisor de la zona del ticket cuando una auditoria
 * registra observaciones. Persiste en base de datos y se transmite en vivo
 * por Reverb (canal privado del usuario) en el mismo request, sin cola.
 * No modifica el ticket: la decision queda en el supervisor.
 */
class ObservacionTicketAuditoria extends Notification implements ShouldBroadcastNow
{
    use Queueable;

    public function __construct(public AuditoriaTrabajo $auditoria)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /** Payload en vivo: datos de la notificacion + contador de no leidas actualizado. */
    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        $sinLeer = method_exists($notifiable, 'unreadNotifications')
            ? $notifiable->unreadNotifications()->count()
            : 0;

        return new BroadcastMessage(array_merge($this->toArray($notifiable), [
            'unread' => $sinLeer,
        ]));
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
