<?php

namespace App\Http\Controllers;

use App\Models\ContratoSla;
use App\Models\Sitio;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SitiosController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();
        $busqueda = $request->string('busqueda')->toString();

        $sitios = Sitio::query()
            ->withCount(['tickets', 'tecnicos'])
            ->with('contratoSla')
            ->when($busqueda !== '', fn ($q) => $q->where('nombre', 'like', '%'.$busqueda.'%')
                ->orWhere('calle', 'like', '%'.$busqueda.'%'))
            // Alcance de autorizacion del supervisor: sus zonas asignadas
            // (dato historico interno, sin clasificacion visible en la UI).
            ->when($usuario->isSupervisor(), fn ($q) => $q->whereIn('zona_id', $usuario->zonaIds()))
            ->orderBy('nombre')
            ->paginate(25);

        return view('sitios.index', compact('sitios', 'busqueda', 'usuario'));
    }

    /**
     * Provincias que este usuario puede usar al crear sitios.
     * Admin: todas las presentes en sitios existentes.
     * Supervisor: las provincias operativas autorizadas
     * (User::provinciasAutorizadas(), fuente unica config/nexo.php)
     * que ademas existan en sitios cargados.
     *
     * @return array<string, string> codigo => nombre
     */
    private function provinciasParaCrear(User $usuario): array
    {
        $query = Sitio::query()
            ->select('provincia_codigo', 'provincia_nombre')
            ->whereNotNull('provincia_codigo')
            ->distinct();

        if ($usuario->isSupervisor()) {
            $query->whereIn('provincia_codigo', $usuario->provinciasAutorizadas());
        }

        return $query->orderBy('provincia_nombre')
            ->get()
            ->mapWithKeys(fn ($s) => [$s->provincia_codigo => $s->provincia_nombre])
            ->all();
    }

    public function crear()
    {
        Gate::authorize('create', Sitio::class);

        return view('sitios.crear', [
            'provincias' => $this->provinciasParaCrear(auth()->user()),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Sitio::class);

        $provincias = $this->provinciasParaCrear($request->user());

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'calle' => ['nullable', 'string', 'max:255'],
            'provincia_codigo' => ['required', Rule::in(array_keys($provincias))],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'notas' => ['nullable', 'string'],
        ], [
            'provincia_codigo.in' => 'La provincia elegida no está dentro de tu ámbito autorizado.',
        ]);

        // El nombre de la provincia sale del servidor, nunca del cliente.
        $sitio = Sitio::create([
            'nombre' => $datos['nombre'],
            'calle' => $datos['calle'] ?? null,
            'provincia_codigo' => $datos['provincia_codigo'],
            'provincia_nombre' => $provincias[$datos['provincia_codigo']],
            'lat' => $datos['lat'] ?? null,
            'lng' => $datos['lng'] ?? null,
            'notas' => $datos['notas'] ?? null,
            'zona_id' => null,
        ]);

        return redirect()
            ->route('sitios.show', $sitio)
            ->with('exito', 'Sitio creado correctamente.');
    }

    public function show(Sitio $sitio)
    {
        $usuario = auth()->user();
        Gate::authorize('view', $sitio);

        $sitio->load(['tecnicos', 'contratoSla', 'tickets' => fn ($q) => $q->latest('fecha_entrada')->limit(50)]);

        $tecnicosDisponibles = User::where('role', User::ROLE_TECNICO)
            ->activas()
            ->orderBy('area')
            ->orderBy('name')
            ->get();

        return view('sitios.show', compact('sitio', 'tecnicosDisponibles'));
    }

    /** Asigna/desasigna tecnicos fijos a un sitio. */
    public function asignarTecnicos(Request $request, Sitio $sitio)
    {
        Gate::authorize('update', $sitio);

        $datos = $request->validate([
            'tecnicos' => ['array'],
            'tecnicos.*' => ['integer', 'exists:users,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $datos['tecnicos'] ?? [])));

        // Solo tecnicos habilitados (activos): una baja nunca queda como fijo
        // aunque se manipule la peticion. Los ya asignados en el historial del
        // sitio no se tocan salvo re-sincronizacion de la seleccion visible.
        $ids = array_values(array_intersect($ids, User::whereIn('id', $ids)
            ->where('role', User::ROLE_TECNICO)
            ->activas()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all()));

        $sitio->tecnicos()->sync(
            collect($ids)->mapWithKeys(fn ($id) => [$id => ['asignado_por' => $request->user()->id]])->all()
        );

        return back()->with('exito', 'Técnicos fijos del sitio actualizados.');
    }

    /** Crea o actualiza el contrato SLA del sitio. */
    public function guardarContrato(Request $request, Sitio $sitio)
    {
        Gate::authorize('update', $sitio);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string'],
            'horas' => ['nullable', 'array'],
            'horas.*' => ['nullable', 'integer', 'min:1'],
            'activo' => ['boolean'],
        ]);

        $horas = [];
        foreach (($datos['horas'] ?? []) as $prioridad => $h) {
            if ($h !== null && $h !== '') {
                $horas[$prioridad] = (int) $h;
            }
        }
        // array vacío = contrato configurado sin prioridades con SLA (no usar default)

        $contrato = $sitio->contratoSla;
        if ($contrato) {
            $contrato->update([
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'] ?? null,
                'horas_por_prioridad' => $horas,
                'activo' => (bool) ($datos['activo'] ?? true),
            ]);
        } else {
            ContratoSla::create([
                'sitio_id' => $sitio->id,
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'] ?? null,
                'horas_por_prioridad' => $horas,
                'activo' => (bool) ($datos['activo'] ?? true),
            ]);
        }

        // recalcular el SLA de los tickets del sitio con el nuevo contrato
        $recalculados = 0;
        $sitio->load('contratoSla');
        foreach ($sitio->tickets as $ticket) {
            $ticket->load('sitio.contratoSla');
            $ticket->calcularSlaVencimiento();
            $ticket->saveQuietly();
            $recalculados++;
        }

        return back()->with('exito', "Contrato SLA guardado. {$recalculados} ticket(s) recalculados.");
    }
}
