<?php

namespace App\Http\Controllers;

use App\Models\RegistroGps;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Tickets\FlujoTicketService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Datos del tablero de despacho (/mapa): cuadrillas derivadas de los
 * tickets del dia con tecnicos asignados (sin entidad gira en el esquema:
 * el conjunto conductor+acompanante surge de la asignacion vigente).
 *
 * Alcance por servidor: Ticket::porRol() (admin global, auditor lectura
 * global actual, supervisor solo su provincia operativa). El tecnico no
 * usa este endpoint (su pantalla de campo consume /gps/posiciones).
 */
class MapaController extends Controller
{
    public function datos(Request $request): JsonResponse
    {
        $usuario = $request->user();
        abort_unless($usuario->isAdmin() || $usuario->isSupervisor() || $usuario->isAuditor(), 403);

        $request->validate([
            'fecha' => ['nullable', 'date'],
            'area' => ['nullable', 'in:mantenimiento,limpieza'],
        ]);

        // Sin clave fecha: hoy. Con fecha vacia (input limpio / boton Todas): todas las giras activas.
        $fecha = $request->has('fecha') ? $request->input('fecha') : now()->toDateString();
        $areaFiltro = $request->input('area');

        return response()->json($this->construirDatos($usuario, $fecha ? (string) $fecha : null, $areaFiltro));
    }

    /** @return array{fecha: string|null, area: string|null, cuadrillas: array} */
    private function construirDatos(User $usuario, ?string $fecha, ?string $areaFiltro): array
    {
        $tickets = Ticket::porRol($usuario)
            ->with(['sitio', 'tecnicos'])
            ->when($fecha !== null,
                fn ($q) => $q->where(fn ($qq) => $qq->whereDate('fecha_entrada', $fecha)->orWhereDate('resuelto_at', $fecha)),
                // Modo todas: giras activas de cualquier fecha (no cerrados).
                fn ($q) => $q->where('estado_workflow', '!=', Ticket::CERRADO))
            ->orderBy('fecha_entrada')
            ->orderBy('numero_orden')
            ->get();

        $grupos = [];
        foreach ($tickets as $ticket) {
            // Solo tecnicos habilitados forman cuadrilla en vivo: una baja (o
            // desactivada/pendiente) asignada historicamente no aparece, aunque
            // su nombre siga en el historial del ticket.
            $tecnicos = $ticket->tecnicos->filter(fn ($t) => $t->puedeEntrar())->values();

            if ($areaFiltro) {
                // Area efectiva: solo 'limpieza' explicita es limpieza; el resto
                // (mantenimiento o sin area cargada) cuenta como cuadrilla tecnica.
                $tecnicos = $tecnicos->filter(fn ($t) => ($t->area === User::AREA_LIMPIEZA ? User::AREA_LIMPIEZA : User::AREA_MANTENIMIENTO) === $areaFiltro)->values();
            }

            if ($tecnicos->isEmpty()) {
                continue;
            }

            $clave = $tecnicos->pluck('id')->implode('-');
            $grupos[$clave]['tecnicos'] = $tecnicos;
            $grupos[$clave]['tickets'][] = $ticket;
        }

        $desde = $fecha !== null ? \Illuminate\Support\Carbon::parse($fecha)->startOfDay() : null;
        $hasta = $desde?->copy()->endOfDay();

        $cuadrillas = [];
        foreach ($grupos as $clave => $grupo) {
            $conductor = $grupo['tecnicos'][0];
            $acompanante = $grupo['tecnicos'][1] ?? null;

            $consultaRegistros = RegistroGps::query()
                ->where('user_id', $conductor->id)
                ->orderBy('registrado_at');
            if ($desde !== null) {
                $consultaRegistros->whereBetween('registrado_at', [$desde, $hasta]);
                $registrosHoy = $consultaRegistros->get();
            } else {
                // Modo todas: recorrido/estado del ultimo dia con GPS del conductor.
                $todosLosRegistros = $consultaRegistros->get();
                $ultimaFecha = $todosLosRegistros->last()?->registrado_at?->toDateString();
                $registrosHoy = $ultimaFecha !== null
                    ? $todosLosRegistros->filter(fn ($r) => $r->registrado_at->toDateString() === $ultimaFecha)->values()
                    : collect();
            }

            $ultimo = $registrosHoy->last();
            $inicio = $registrosHoy->where('tipo', 'check_in')->first()?->registrado_at;
            $fin = $registrosHoy->where('tipo', 'check_out')->last()?->registrado_at;

            $estado = 'Disponible';
            if ($ultimo) {
                if ($ultimo->registrado_at->lt(now()->subMinutes(15)) && $ultimo->tipo !== 'check_out') {
                    $estado = 'Sin conexión';
                } elseif ($ultimo->tipo === 'check_in') {
                    $estado = 'En sitio';
                } elseif ($ultimo->tipo === 'tracking') {
                    $estado = 'En traslado';
                }
            }

            $minutos = null;
            if ($inicio) {
                $minutos = (int) $inicio->diffInMinutes($fin ?? now());
            }

            $rutaPlanificada = [];
            $paradas = [];
            foreach ($grupo['tickets'] as $ticket) {
                if ($ticket->sitio && $ticket->sitio->lat !== null && $ticket->sitio->lng !== null) {
                    $rutaPlanificada[] = [(float) $ticket->sitio->lat, (float) $ticket->sitio->lng];
                }

                $paradas[] = [
                    'ticket_id' => $ticket->id,
                    'numero_orden' => $ticket->numero_orden,
                    'mda' => $ticket->mda,
                    'calle' => $ticket->calle ?? $ticket->sitio?->calle,
                    'estado' => $ticket->estado_workflow,
                    'hora_estimada' => optional($ticket->sla_vencimiento)->toIso8601String(),
                    'hora_real' => optional($ticket->resuelto_at)->toIso8601String(),
                ];
            }

            $cuadrillas[] = [
                'id' => $clave,
                'conductor' => ['id' => $conductor->id, 'nombre' => $conductor->name],
                'acompanante' => $acompanante
                    ? ['id' => $acompanante->id, 'nombre' => $acompanante->name]
                    : null,
                'estado' => $estado,
                'inicio' => optional($inicio)->toIso8601String(),
                'fin' => optional($fin)->toIso8601String(),
                'minutos' => $minutos,
                'km' => $this->kmDelRecorrido($registrosHoy),
                'ultima_sincronizacion' => optional($ultimo?->registrado_at)->toIso8601String(),
                'posicion_actual' => $ultimo
                    ? ['lat' => (float) $ultimo->lat, 'lng' => (float) $ultimo->lng, 'tipo' => $ultimo->tipo]
                    : null,
                'ruta_planificada' => $rutaPlanificada,
                'ruta_real' => $registrosHoy->map(fn ($r) => [(float) $r->lat, (float) $r->lng])->all(),
                'paradas' => $paradas,
            ];
        }

        return [
            'fecha' => $fecha,
            'area' => $areaFiltro,
            'cuadrillas' => $cuadrillas,
        ];
    }

    /**
     * Tickets elegibles para asignar desde el mapa (no cerrados, del alcance
     * porRol) + tecnicos habilitados separados por area para el modal.
     */
    public function ticketsDisponibles(Request $request): JsonResponse
    {
        $usuario = $request->user();
        abort_unless($usuario->isAdmin() || $usuario->isSupervisor(), 403);

        $request->validate([
            'fecha' => ['nullable', 'date'],
            'buscar' => ['nullable', 'string', 'max:100'],
        ]);

        $fecha = $request->has('fecha') ? $request->input('fecha') : now()->toDateString();
        $buscar = trim((string) $request->input('buscar', ''));

        // Con busqueda manda el texto sobre TODAS las fechas y estados: quien
        // busca un numero concreto (ej. 400000101183, importado/cerrado) debe
        // encontrarlo. Sin busqueda: abiertos; del dia del filtro si hay fecha
        // (fecha vacia = todas las fechas, igual que /mapa/datos).
        $tickets = Ticket::porRol($usuario)
            ->when($buscar === '', fn ($q) => $q->where('estado_workflow', '!=', Ticket::CERRADO))
            ->when($buscar === '' && $fecha, fn ($q) => $q
                ->where(fn ($qq) => $qq->whereDate('fecha_entrada', $fecha)->orWhereDate('resuelto_at', $fecha)))
            ->when($buscar !== '', fn ($q) => $q->where(fn ($qq) => $qq
                ->where('numero_orden', 'like', "%{$buscar}%")
                ->orWhere('mda', 'like', "%{$buscar}%")
                ->orWhere('calle', 'like', "%{$buscar}%")
                ->orWhere('texto_breve', 'like', "%{$buscar}%")))
            ->with('tecnicos:id,name')
            ->orderBy('numero_orden')
            ->limit($buscar !== '' ? 50 : 100)
            ->get()
            ->map(fn (Ticket $t) => [
                'id' => $t->id,
                'numero_orden' => $t->numero_orden,
                'mda' => $t->mda,
                'calle' => $t->calle ?? $t->sitio?->calle,
                'texto_breve' => $t->texto_breve,
                'estado_workflow' => $t->estado_workflow,
                'tecnicos_ids' => $t->tecnicos->pluck('id')->all(),
            ]);

        $tecnicos = $usuario->isSupervisor()
            ? $usuario->tecnicos()->get(['users.id', 'users.name', 'users.area'])
            : User::where('role', User::ROLE_TECNICO)->activas()->orderBy('area')->orderBy('name')->get(['id', 'name', 'area']);

        $agrupados = ['cuadrilla' => [], 'limpieza' => []];
        foreach ($tecnicos as $tec) {
            $grupo = $tec->area === User::AREA_LIMPIEZA ? 'limpieza' : 'cuadrilla';
            $agrupados[$grupo][] = ['id' => $tec->id, 'name' => $tec->name, 'area' => $tec->area];
        }

        return response()->json(['tickets' => $tickets, 'tecnicos' => $agrupados]);
    }

    /** Asigna (o reasigna) tecnicos a un ticket desde el modal del mapa. */
    public function asignar(Request $request): JsonResponse
    {
        $usuario = $request->user();
        abort_unless($usuario->isAdmin() || $usuario->isSupervisor(), 403);

        $datos = $request->validate([
            'ticket_id' => ['required', 'integer', 'exists:tickets,id'],
            'tecnico_ids' => ['required', 'array', 'min:1'],
            'tecnico_ids.*' => ['integer', 'exists:users,id'],
            'fecha' => ['nullable', 'date'],
        ]);

        $ticket = Ticket::findOrFail($datos['ticket_id']);
        Gate::authorize('assign', $ticket);

        $ids = array_values(array_unique(array_map('intval', $datos['tecnico_ids'])));

        if ($usuario->isSupervisor()) {
            $invalidos = array_diff($ids, $usuario->tecnicoIds());
            if ($invalidos !== []) {
                return response()->json(['message' => 'Solo podés asignar técnicos que estén bajo tu supervisión.'], 422);
            }
        }

        try {
            app(FlujoTicketService::class)->asignar($ticket, $ids, $usuario);
        } catch (AuthorizationException|\LogicException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Técnicos asignados.',
            'ticket_id' => $ticket->id,
            'datos' => $this->construirDatos($usuario, $this->fechaParaRespuesta($request, $ticket, $datos['fecha'] ?? null), null),
        ]);
    }

    /** Quita la parada de la gira: desasigna los tecnicos de ese ticket (sin eliminarlo). */
    public function desasignar(Request $request): JsonResponse
    {
        $usuario = $request->user();
        abort_unless($usuario->isAdmin() || $usuario->isSupervisor(), 403);

        $datos = $request->validate([
            'ticket_id' => ['required', 'integer', 'exists:tickets,id'],
            'fecha' => ['nullable', 'date'],
        ]);

        $ticket = Ticket::findOrFail($datos['ticket_id']);
        Gate::authorize('assign', $ticket);

        try {
            app(FlujoTicketService::class)->desasignar($ticket, $usuario);
        } catch (AuthorizationException|\LogicException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Parada quitada de la gira.',
            'ticket_id' => $ticket->id,
            'datos' => $this->construirDatos($usuario, $this->fechaParaRespuesta($request, $ticket, $datos['fecha'] ?? null), null),
        ]);
    }

    /**
     * Fecha para los datos devueltos tras asignar/desasignar: si la vista pidio
     * fecha vacia ("Todas") o el ticket es de otra fecha que la filtrada, se
     * devuelve la gira consolidada (null) para que ninguna parada se pierda.
     */
    private function fechaParaRespuesta(Request $request, Ticket $ticket, ?string $fechaSolicitada): ?string
    {
        $fechaTicket = $ticket->fecha_entrada?->toDateString() ?? $ticket->resuelto_at?->toDateString();

        if ($request->has('fecha') && $fechaSolicitada === null) {
            return null;
        }
        if ($fechaSolicitada !== null && $fechaTicket !== null && $fechaSolicitada !== $fechaTicket) {
            return null;
        }

        return $fechaTicket ?? $fechaSolicitada ?? now()->toDateString();
    }

    /**
     * Km entre puntos consecutivos del recorrido ya cargado (haversine).
     * Equivale al calculo PostGIS de RegistroGps::kmRecorridos para los
     * mismos puntos, sin depender del motor en este endpoint.
     *
     * @param  \Illuminate\Support\Collection<int, RegistroGps>  $registros
     */
    private function kmDelRecorrido($registros): float
    {
        $puntos = $registros
            ->filter(fn ($r) => $r->lat !== null && $r->lng !== null)
            ->values();

        $metros = 0.0;
        for ($i = 1; $i < $puntos->count(); $i++) {
            $a = $puntos[$i - 1];
            $b = $puntos[$i];
            $dLat = deg2rad((float) $b->lat - (float) $a->lat);
            $dLng = deg2rad((float) $b->lng - (float) $a->lng);
            $h = sin($dLat / 2) ** 2
                + cos(deg2rad((float) $a->lat)) * cos(deg2rad((float) $b->lat)) * sin($dLng / 2) ** 2;
            $metros += 2 * 6371000 * asin(min(1.0, sqrt($h)));
        }

        return round($metros / 1000, 2);
    }
}
