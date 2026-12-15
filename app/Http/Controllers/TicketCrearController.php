<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketHistorial;
use Illuminate\Http\Request;
use App\Models\Sitio;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Registro manual de tickets uno por uno (solo supervisores). */
class TicketCrearController extends Controller
{
    public function create()
    {
        $usuario = Auth::user();
        Gate::authorize('create', Ticket::class);

        // Sitios ofrecidos segun rol: el supervisor solo ve los de sus zonas
        // (los sin zona quedan excluidos); el administrador ve todos.
        $sitios = $usuario->isSupervisor()
            ? Sitio::whereIn('zona_id', $usuario->zonaIds())->orderBy('nombre')->get()
            : Sitio::orderBy('nombre')->get();

        return view('tickets.crear', [
            'prioridades' => array_keys(Ticket::PRIORIDAD_HORAS),
            'tecnicos' => $usuario->tecnicos()->get(),
            'sitios' => $sitios,
        ]);
    }

    public function store(Request $request)
    {
        $usuario = Auth::user();

        $datos = $request->validate([
            'mda' => ['nullable', 'string', 'max:100'],
            'numero_orden' => ['required', 'string', 'max:100', 'unique:tickets,numero_orden'],
            'clase_orden' => ['required', 'string', 'max:20', 'in:FSMA,FSMC'],
            'fecha_entrada' => ['required', 'date'],
            'fecha_modificacion_maestro' => ['nullable', 'date'],
            'texto_breve' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'calle' => ['nullable', 'string', 'max:255'],
            'ubicacion' => ['required', 'string', 'max:255'],
            'sitio_id' => ['nullable', 'exists:sitios,id'],
            'provincia_nombre' => ['required', 'string', 'max:100'],
            'doc_adjunto' => ['nullable', 'string', 'max:255'],
            'inicio_extrema' => ['nullable', 'date'],
            'fin_extrema' => ['nullable', 'date', 'after_or_equal:fecha_entrada'],
            'prioridad' => ['required', 'string', 'max:50', Rule::in(array_keys(Ticket::PRIORIDAD_HORAS))],
            'documentacion' => ['nullable', 'string', 'max:500'],
            'comentarios' => ['nullable', 'string'],
            'fotos_texto' => ['nullable', 'string'],
            // Retirados de la interfaz (columnas historicas conservadas):
            // grupo_planificador, area_empresa, estatus, estado (Excel),
            // lo_resolvio, fecha_resolucion, comentarios_extra y anio ya no
            // se validan ni se aceptan desde este formulario. Lo resolvió y
            // la fecha de resolución los estampa el flujo al resolver.
        ], [
            'numero_orden.unique' => 'Ya existe un ticket con este N° de orden.',
            'numero_orden.required' => 'El N° de orden es obligatorio.',
            'ubicacion.required' => 'La ubicación es obligatoria.',
            'prioridad.required' => 'La prioridad es obligatoria.',
        ]);

        Gate::authorize('create', Ticket::class);

        // El sitio es opcional en el formulario: si viene informado, el
        // supervisor solo puede usar sitios de sus zonas autorizadas.
        if ($usuario->isSupervisor() && ! empty($datos['sitio_id'])) {
            $sitio = Sitio::findOrFail($datos['sitio_id']);
            if ($sitio->zona_id === null || ! in_array($sitio->zona_id, $usuario->zonaIds(), true)) {
                abort(403, 'El sitio no pertenece a su zona autorizada.');
            }
        }

        $provinciaNombres = [
            'A32' => 'CHACO', 'A33' => 'CORRIENTES', 'A34' => 'ENTRE RIOS', 'A35' => 'MISIONES',
            'A36' => 'FORMOSA', 'A41' => 'CATAMARCA', 'A43' => 'JUJUY', 'A45' => 'RIOJA',
            'A47' => 'SALTA', 'A48' => 'SANTIAGO DEL ESTERO',
        ];

        // La UI pide solo el nombre de provincia (ej. FORMOSA): el codigo
        // asociado se deriva aca, sin exponerlo como campo separado.
        $sinAcentos = fn (string $texto) => strtr(mb_strtoupper(trim($texto)), 'ÁÉÍÓÚÜÑ', 'AEIOUUN');
        $nombreNormalizado = $sinAcentos((string) $datos['provincia_nombre']);
        $codigoProvincia = null;
        foreach ($provinciaNombres as $codigo => $nombre) {
            if ($sinAcentos($nombre) === $nombreNormalizado) {
                $codigoProvincia = $codigo;
                break;
            }
        }
        if ($codigoProvincia === null) {
            throw ValidationException::withMessages([
                'provincia_nombre' => 'La provincia indicada no es válida. Usá una de: ' . implode(', ', $provinciaNombres) . '.',
            ]);
        }
        $datos['provincia_codigo'] = $codigoProvincia;
        $datos['provincia_nombre'] = $provinciaNombres[$codigoProvincia];

        DB::transaction(function () use ($datos, $usuario) {
            $tipo = $datos['clase_orden'] === 'FSMC' ? 'preventivo' : 'correctivo';
            // Conservamos 'clase_orden': la columna es NOT NULL en la BD.
            // El modelo no sobrescribe 'tipo' porque ya lo seteamos arriba.

            $estadoExcel = strtoupper(trim((string) ($datos['estado'] ?? '')));
            if ($estadoExcel === 'REALIZADO') {
                $datos['estado_workflow'] = Ticket::RESUELTO;
                $datos['resuelto_at'] = $datos['fecha_resolucion']
                    ? \Carbon\Carbon::parse($datos['fecha_resolucion'])->toDateTimeString()
                    : now();
            } else {
                $datos['estado_workflow'] = Ticket::NUEVO;
            }

            $datos['tipo'] = $tipo;
            $datos['importado_por'] = $usuario->id;
            $datos['importado_at'] = now();
            $datos['origen_hoja'] = 'FORMULARIO';
            $datos['fila_origen'] = null;

            $ticket = Ticket::create($datos);

            TicketHistorial::create([
                'ticket_id' => $ticket->id,
                'user_id' => $usuario->id,
                'accion' => 'creado_manual',
                'detalles' => ['numero_orden' => $ticket->numero_orden],
            ]);
        });

        $ticketCreado = Ticket::where('numero_orden', $datos['numero_orden'])->first();

        return redirect()->route('tickets.show', $ticketCreado?->id ?? $datos['numero_orden'])
            ->with('exito', 'Ticket creado correctamente.');
    }
}
