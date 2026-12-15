<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

/**
 * Notificacion de evento de ticket (asignacion, desasignacion, listo para
 * cerrar, documentacion devuelta, reapertura). Persiste en BD y se transmite
 * en vivo por el canal privado del destinatario (campana/toast del layout).
 *
 * Payload esperado en data: tipo, ticket_id, numero_orden, resumen,
 * actor_id, actor_nombre, fecha.
 */
class TicketEventoNotificacion extends Notification implements ShouldBroadcastNow
{
    use Queueable;

    /** @param array<string, mixed> $data */
    public function __construct(public array $data)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return $this->data;
    }

    /** Payload en vivo: datos + contador de no leidas actualizado para el badge. */
    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        $sinLeer = method_exists($notifiable, 'unreadNotifications')
            ? $notifiable->unreadNotifications()->count()
            : 0;

        return new BroadcastMessage(array_merge($this->toArray($notifiable), [
            'unread' => $sinLeer,
        ]));
    }
}
