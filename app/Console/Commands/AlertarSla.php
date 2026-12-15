<?php

namespace App\Console\Commands;

use App\Models\AlertaSla;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketEventoNotificacion;
use App\Services\InvitacionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class AlertarSla extends Command
{
    protected $signature = 'sla:alertar';

    protected $description = 'Crea las alertas SLA y notifica: vencen en 24h, vencidos e invitaciones vencidas';

    public function handle(): int
    {
        // ====== por vencer: vence dentro de las proximas 24 horas ======
        $porVencer = Ticket::query()
            ->whereNotNull('sla_vencimiento')
            ->whereBetween('sla_vencimiento', [now(), now()->addDay()])
            ->where('estado_workflow', '!=', Ticket::CERRADO)
            ->whereDoesntHave('alertas', fn ($q) => $q->where('tipo', AlertaSla::TIPO_POR_VENCER))
            ->get();

        foreach ($porVencer as $ticket) {
            $mensaje = sprintf(
                'El ticket #%s vence el %s (%s).',
                $ticket->numero_orden,
                $ticket->sla_vencimiento->format('d/m/Y H:i'),
                $ticket->prioridad ?? 'sin prioridad'
            );
            AlertaSla::create([
                'ticket_id' => $ticket->id,
                'tipo' => AlertaSla::TIPO_POR_VENCER,
                'mensaje' => $mensaje,
            ]);
            $this->notificar(
                $ticket,
                'sla_por_vencer',
                $mensaje,
                $this->supervisoresDeProvincia($ticket)->merge($ticket->tecnicos()->get())
            );
        }

        // ====== vencidos: paso el sla y sigue sin cerrar ======
        $vencidos = Ticket::query()
            ->whereNotNull('sla_vencimiento')
            ->where('sla_vencimiento', '<', now())
            ->where('estado_workflow', '!=', Ticket::CERRADO)
            ->whereDoesntHave('alertas', fn ($q) => $q->where('tipo', AlertaSla::TIPO_VENCIDO))
            ->get();

        foreach ($vencidos as $ticket) {
            $mensaje = sprintf(
                'VENCIDO: el ticket #%s venció el %s (%s).',
                $ticket->numero_orden,
                $ticket->sla_vencimiento->format('d/m/Y H:i'),
                $ticket->prioridad ?? 'sin prioridad'
            );
            AlertaSla::create([
                'ticket_id' => $ticket->id,
                'tipo' => AlertaSla::TIPO_VENCIDO,
                'mensaje' => $mensaje,
            ]);

            $ticket->sla_alertado_at = now();
            $ticket->saveQuietly();

            $this->notificar(
                $ticket,
                'sla_vencido',
                $mensaje,
                $this->adminsActivos()
                    ->merge($this->supervisoresDeProvincia($ticket))
                    ->merge($ticket->tecnicos()->get())
            );
        }

        // Invitaciones que vencieron en esta corrida: un solo aviso a admins.
        $invitacionesVencidas = app(InvitacionService::class)->marcarVencidas();
        if ($invitacionesVencidas > 0) {
            Notification::send($this->adminsActivos(), new TicketEventoNotificacion([
                'tipo' => 'invitaciones_vencidas',
                'ticket_id' => null,
                'numero_orden' => null,
                'resumen' => "Hay {$invitacionesVencidas} invitación(es) vencida(s) sin usar; las cuentas siguen pendientes de activación.",
                'actor_id' => null,
                'actor_nombre' => 'Sistema',
                'fecha' => now()->toIso8601String(),
            ]));
        }

        $this->info(sprintf(
            'Alertas creadas: %d por vencer, %d vencidas.',
            $porVencer->count(),
            $vencidos->count()
        ));

        return self::SUCCESS;
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, User> */
    private function adminsActivos()
    {
        return User::where('role', User::ROLE_ADMIN)->where('activo', true)->get();
    }

    /** Supervisores activos cuya provincia operativa incluye la del ticket. */
    private function supervisoresDeProvincia(Ticket $ticket)
    {
        $codigo = strtoupper((string) $ticket->provincia_codigo);

        return User::where('role', User::ROLE_SUPERVISOR)
            ->where('activo', true)
            ->get()
            ->filter(fn (User $supervisor) => in_array($codigo, $supervisor->provinciasAutorizadas(), true))
            ->values();
    }

    private function notificar(Ticket $ticket, string $tipo, string $resumen, $destinatarios): void
    {
        $destinatarios = collect($destinatarios)->unique('id');

        if ($destinatarios->isEmpty()) {
            return;
        }

        Notification::send($destinatarios, new TicketEventoNotificacion([
            'tipo' => $tipo,
            'ticket_id' => $ticket->id,
            'numero_orden' => $ticket->numero_orden,
            'resumen' => $resumen,
            'actor_id' => null,
            'actor_nombre' => 'Sistema',
            'fecha' => now()->toIso8601String(),
        ]));
    }
}
