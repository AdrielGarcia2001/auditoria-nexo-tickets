<?php

namespace App\Http\Controllers;

use App\Models\AuditoriaTrabajo;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\WeekDay;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CalendarioController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'mes' => ['nullable', 'date_format:Y-m'],
        ]);

        $mes = Carbon::parse(($validated['mes'] ?? now()->format('Y-m')).'-01')->startOfMonth();
        $desde = $mes->copy()->startOfMonth();
        $hasta = $mes->copy()->endOfMonth();
        $usuario = $request->user();
        $eventos = $this->eventosDelMes($usuario, $desde, $hasta);
        $coleccionEventos = collect($eventos);
        $eventosPorFecha = $coleccionEventos
            ->groupBy('fecha')
            ->map(fn ($eventosDelDia) => $eventosDelDia->values()->all())
            ->all();

        $estados = $coleccionEventos->pluck('estado')->filter()->unique()->sort()->values()->all();
        $prioridades = $coleccionEventos->pluck('prioridad')->filter()->unique()->sort()->values()->all();
        $dias = $this->diasDelCalendario($mes);
        $hoy = today();
        $fechaSeleccionada = $mes->isSameMonth($hoy) ? $hoy->toDateString() : $mes->toDateString();
        $fechaSeleccionadaLegible = ucfirst(
            Carbon::parse($fechaSeleccionada)->locale('es')->translatedFormat('j \d\e F')
        );
        $nombreMes = ucfirst($mes->copy()->locale('es')->translatedFormat('F Y'));
        $mesActual = now()->format('Y-m');
        $mesAnterior = $mes->copy()->subMonth()->format('Y-m');
        $mesSiguiente = $mes->copy()->addMonth()->format('Y-m');

        return view('calendario.index', compact(
            'eventosPorFecha',
            'estados',
            'prioridades',
            'dias',
            'mes',
            'mesActual',
            'mesAnterior',
            'mesSiguiente',
            'nombreMes',
            'fechaSeleccionada',
            'fechaSeleccionadaLegible'
        ));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function eventosDelMes(User $usuario, Carbon $desde, Carbon $hasta): array
    {
        $eventos = $usuario->isAuditor()
            ? []
            : $this->eventosVisitas($usuario, $desde, $hasta);

        $eventos = array_merge(
            $eventos,
            $this->eventosVencimientosSla($usuario, $desde, $hasta),
            $this->eventosAuditorias($usuario, $desde, $hasta)
        );

        return collect($eventos)
            ->sortBy(fn (array $evento) => $evento['fecha'].' '.($evento['hora'] ?? '00:00'))
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function eventosVisitas(User $usuario, Carbon $desde, Carbon $hasta): array
    {
        $eventos = [];
        $tickets = $this->ticketsVisibles($usuario)
            ->with(['sitio:id,nombre', 'tecnicos:id,name'])
            ->whereRaw(
                'COALESCE(tickets.inicio_extrema, tickets.fecha_entrada) BETWEEN ? AND ?',
                [$desde->toDateString(), $hasta->toDateString()]
            )
            ->get();

        foreach ($tickets as $ticket) {
            /** @var Ticket $ticket */
            $fecha = $ticket->inicio_extrema ?? $ticket->fecha_entrada;
            if ($fecha !== null) {
                $eventos[] = $this->eventoTicket($ticket, 'visita', Carbon::parse((string) $fecha));
            }
        }

        return $eventos;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function eventosVencimientosSla(User $usuario, Carbon $desde, Carbon $hasta): array
    {
        $eventos = [];
        $tickets = $this->ticketsVisibles($usuario)
            ->pendientes()
            ->with(['sitio:id,nombre', 'tecnicos:id,name'])
            ->where(function (Builder $query) use ($desde, $hasta): void {
                $query->whereBetween('tickets.sla_vencimiento', [
                    $desde->copy()->startOfDay(),
                    $hasta->copy()->endOfDay(),
                ])->orWhere(function (Builder $query) use ($desde, $hasta): void {
                    $query->whereNull('tickets.sla_vencimiento')
                        ->whereBetween('tickets.fin_extrema', [
                            $desde->toDateString(),
                            $hasta->toDateString(),
                        ]);
                });
            })
            ->get();

        foreach ($tickets as $ticket) {
            /** @var Ticket $ticket */
            $fecha = $ticket->sla_vencimiento ?? $ticket->fin_extrema;
            if ($fecha !== null) {
                $eventos[] = $this->eventoTicket(
                    $ticket,
                    'sla',
                    Carbon::parse((string) $fecha),
                    $ticket->sla_vencimiento?->format('H:i')
                );
            }
        }

        return $eventos;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function eventosAuditorias(User $usuario, Carbon $desde, Carbon $hasta): array
    {
        $eventos = [];
        $auditorias = AuditoriaTrabajo::query()
            ->with(['ticket.sitio:id,nombre', 'ticket.tecnicos:id,name', 'auditor:id,name'])
            ->whereBetween('created_at', [
                $desde->copy()->startOfDay(),
                $hasta->copy()->endOfDay(),
            ])
            ->whereIn('ticket_id', $this->ticketsVisibles($usuario)->select('tickets.id'))
            ->get();

        foreach ($auditorias as $auditoria) {
            /** @var AuditoriaTrabajo $auditoria */
            $eventos[] = $this->eventoAuditoria($auditoria);
        }

        return $eventos;
    }

    /**
     * Aplica el alcance ya usado por tickets y limita a los técnicos o zonas
     * asignados al supervisor.
     *
     * @return Builder<Ticket>
     */
    private function ticketsVisibles(User $usuario): Builder
    {
        $query = Ticket::query()->porRol($usuario);

        if ($usuario->isSupervisor()) {
            $tecnicos = $usuario->tecnicoIds();
            $zonas = $usuario->zonaIds();

            $query->where(function (Builder $query) use ($tecnicos, $zonas): void {
                $query->whereHas('tecnicos', fn (Builder $tecnicosQuery) => $tecnicosQuery->whereIn('users.id', $tecnicos))
                    ->orWhereHas('sitio', fn (Builder $sitiosQuery) => $sitiosQuery->whereIn('sitios.zona_id', $zonas));
            });
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function eventoTicket(
        Ticket $ticket,
        string $tipo,
        CarbonInterface $fecha,
        ?string $hora = null
    ): array {
        $estado = $ticket->estado_workflow ?? $ticket->estado ?? 'sin_estado';
        $codigo = implode(' · ', array_filter([
            $ticket->mda ? 'MDA '.$ticket->mda : null,
            'Orden '.$ticket->numero_orden,
        ]));

        return [
            'id' => $tipo.'-'.$ticket->id,
            'tipo' => $tipo,
            'tipo_label' => match ($tipo) {
                'visita' => 'Visita / Orden',
                'sla' => 'Vencimiento SLA',
                default => 'Auditoría',
            },
            'fecha' => $fecha->format('Y-m-d'),
            'hora' => $hora,
            'codigo' => $codigo,
            'titulo' => $ticket->texto_breve ?: 'Orden operativa',
            'sitio' => $ticket->sitio?->nombre ?? 'Sitio sin asignar',
            'tecnico' => $ticket->tecnicos->pluck('name')->filter()->implode(', ') ?: 'Sin técnico asignado',
            'estado' => $estado,
            'estado_label' => $this->etiquetaEstado($estado),
            'prioridad' => $ticket->prioridad ?? 'Sin prioridad',
            'url' => route('tickets.show', $ticket),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function eventoAuditoria(AuditoriaTrabajo $auditoria): array
    {
        $fecha = Carbon::parse($auditoria->created_at ?? now());
        $evento = $this->eventoTicket(
            $auditoria->ticket,
            'auditoria',
            $fecha,
            $fecha->format('H:i')
        );
        $evento['id'] = 'auditoria-'.$auditoria->id;
        $evento['titulo'] = 'Auditoría: '.$auditoria->resultadoLabel();
        $evento['estado'] = $auditoria->resultado;
        $evento['estado_label'] = $auditoria->resultadoLabel();
        $evento['auditor'] = $auditoria->auditor?->name ?? 'Auditor';

        return $evento;
    }

    private function etiquetaEstado(string $estado): string
    {
        return match ($estado) {
            Ticket::NUEVO => 'Nuevo',
            Ticket::RESUELTO => 'Resuelto',
            Ticket::CERRADO => 'Cerrado',
            default => ucfirst(str_replace('_', ' ', $estado)),
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function diasDelCalendario(Carbon $mes): array
    {
        $primero = $mes->copy()->startOfWeek(WeekDay::Monday->value);
        $ultimo = $mes->copy()->endOfMonth()->endOfWeek(WeekDay::Sunday->value);
        $dias = [];

        for ($dia = $primero->copy(); $dia->lte($ultimo); $dia->addDay()) {
            $dias[] = [
                'fecha' => $dia->toDateString(),
                'numero' => $dia->day,
                'mes_actual' => $dia->month === $mes->month,
                'hoy' => $dia->isToday(),
            ];
        }

        return $dias;
    }
}
