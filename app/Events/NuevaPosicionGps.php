<?php

namespace App\Events;

use App\Models\SupervisorTecnico;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Se dispara cada vez que un tecnico registra una posicion GPS.
 *
 * Se publica solo en canales privados por destinatario:
 * - mapa.vivo.admin (administradores)
 * - mapa.vivo.auditor (auditores, solo lectura del tablero)
 * - mapa.vivo.supervisor.{id} (supervisores asignados al tecnico que reporta)
 * - mapa.vivo.user.{id} (el propio usuario que reporta)
 *
 * Asi un supervisor o tecnico nunca recibe posiciones fuera de su ambito,
 * del mismo modo que el endpoint HTTP /gps/posiciones ya filtra por rol.
 */
class NuevaPosicionGps implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $userId,
        public string $nombre,
        public ?string $area = null,
        public float $lat = 0.0,
        public float $lng = 0.0,
        public ?int $ticketId = null,
        public string $tipo = 'tracking',
        public ?string $registradoAt = null,
    ) {
    }

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        $canales = [
            new PrivateChannel('mapa.vivo.admin'),
            new PrivateChannel('mapa.vivo.auditor'),
            new PrivateChannel('mapa.vivo.user.'.$this->userId),
        ];

        $supervisores = SupervisorTecnico::query()
            ->where('tecnico_id', $this->userId)
            ->pluck('supervisor_id');

        foreach ($supervisores as $supervisorId) {
            $canales[] = new PrivateChannel('mapa.vivo.supervisor.'.$supervisorId);
        }

        return $canales;
    }

    public function broadcastAs(): string
    {
        return 'posicion.nueva';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'user_id' => $this->userId,
            'nombre' => $this->nombre,
            'area' => $this->area,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'ticket_id' => $this->ticketId,
            'tipo' => $this->tipo,
            'registrado_at' => $this->registradoAt,
        ];
    }
}
