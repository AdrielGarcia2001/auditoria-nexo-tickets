<?php

namespace App\Http\Controllers;

use App\Models\RegistroGps;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        $fecha = $request->input('fecha', now()->toDateString());
        $areaFiltro = $request->input('area');

        $tickets = Ticket::porRol($usuario)
            ->with(['sitio', 'tecnicos'])
            ->where(fn ($q) => $q->whereDate('fecha_entrada', $fecha)->orWhereDate('resuelto_at', $fecha))
            ->orderBy('fecha_entrada')
            ->orderBy('numero_orden')
            ->get();

        $grupos = [];
        foreach ($tickets as $ticket) {
            $tecnicos = $ticket->tecnicos
                ->sortBy(fn ($t) => optional($t->pivot->created_at)->timestamp ?? 0)
                ->values();

            if ($areaFiltro) {
                $tecnicos = $tecnicos->filter(fn ($t) => $t->area === $areaFiltro)->values();
            }

            if ($tecnicos->isEmpty()) {
                continue;
            }

            $clave = $tecnicos->pluck('id')->implode('-');
            $grupos[$clave]['tecnicos'] = $tecnicos;
            $grupos[$clave]['tickets'][] = $ticket;
        }

        $desde = \Illuminate\Support\Carbon::parse($fecha)->startOfDay();
        $hasta = $desde->copy()->endOfDay();

        $cuadrillas = [];
        foreach ($grupos as $clave => $grupo) {
            $conductor = $grupo['tecnicos'][0];
            $acompanante = $grupo['tecnicos'][1] ?? null;

            $registrosHoy = RegistroGps::query()
                ->where('user_id', $conductor->id)
                ->whereBetween('registrado_at', [$desde, $hasta])
                ->orderBy('registrado_at')
                ->get();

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

        return response()->json([
            'fecha' => $fecha,
            'area' => $areaFiltro,
            'cuadrillas' => $cuadrillas,
        ]);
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
