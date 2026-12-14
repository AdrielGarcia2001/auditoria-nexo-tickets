<?php

namespace App\Http\Controllers;

use App\Models\SupervisorTecnico;
use App\Models\SupervisorZona;
use App\Models\User;
use App\Models\Zona;
use App\Services\InvitacionService;
use App\Services\UsuarioEstadoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Panel del administrador: creación y gestión de cuentas de usuarios.
 * - El administrador crea cuentas con estado pendiente de invitación.
 * - El usuario recibe un enlace para establecer su propia contraseña.
 * - El administrador no conoce ni establece la contraseña definitiva.
 */
class UsuariosController extends Controller
{
    public function __construct(
        private InvitacionService $invitacionService,
        private UsuarioEstadoService $usuarioEstadoService
    ) {
    }
    public function index()
    {
        Gate::authorize('viewAny', User::class);

        $usuarios = User::orderByDesc('role')->orderBy('name')->get();

        return view('usuarios.index', ['usuarios' => $usuarios]);
    }

    public function crear()
    {
        Gate::authorize('create', User::class);

        return view('usuarios.crear');
    }

    public function store(Request $request)
    {
        Gate::authorize('create', User::class);

        $datos = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:admin,supervisor,tecnico,auditor'],
            // El area solo existe para tecnicos: obligatoria en ese rol y
            // prohibida en cualquier otro (aunque se manipule la peticion).
            'area' => [
                Rule::requiredIf(fn () => $request->input('role') === 'tecnico'),
                Rule::prohibitedIf(fn () => $request->input('role') !== 'tecnico'),
                'nullable',
                'in:mantenimiento,limpieza',
            ],
            'telefono' => ['nullable', 'string', 'max:40'],
        ], [
            'area.required' => 'El área es obligatoria para el técnico.',
            'area.prohibited' => 'El área solo puede asignarse a usuarios con rol Técnico.',
            'area.in' => 'El área seleccionada no es válida.',
        ]);

        // Segunda barrera: fuera del rol tecnico el area siempre es nula.
        $areaAsignada = $datos['role'] === 'tecnico' ? ($datos['area'] ?? null) : null;

        // Verificar que no exista ya una invitación vigente para este email
        if ($this->invitacionService->existeVigentePorEmail($datos['email'])) {
            throw ValidationException::withMessages([
                'email' => 'Ya existe una invitación vigente para este correo.',
            ]);
        }

        // Crear usuario con contraseña aleatoria (hash, nunca se muestra ni se envía)
        $passwordAleatorio = Str::random(60);

        $usuario = User::create([
            'name' => $datos['name'],
            'email' => $datos['email'],
            'password' => bcrypt($passwordAleatorio),
            'role' => $datos['role'],
            'area' => $areaAsignada,
            'telefono' => $datos['telefono'] ?? null,
            'activo' => false,
            'estado_cuenta' => User::ESTADO_PENDIENTE,
            'password_cambiado' => false,
        ]);

        // Generar invitación
        $resultado = $this->invitacionService->crear([
            'usuario_id' => $usuario->id,
            'email' => $datos['email'],
            'generado_por' => auth()->id(),
            'motivo' => 'Creación de cuenta con invitación',
            'detalles' => [
                'role' => $datos['role'],
                'area' => $areaAsignada,
            ],
        ]);

        // Enviar correo de invitación y marcar como enviada solo si el transporte lo acepta
        $this->invitacionService->enviar($resultado['invitacion']->id, $resultado['token_plano']);

        return redirect()
            ->route('usuarios.index')
            ->with('exito', "Cuenta de {$datos['name']} creada con estado pendiente. Se ha enviado la invitación a {$datos['email']}.");
    }

    public function alternarActivo(User $user)
    {
        Gate::authorize('alternarActivo', User::class);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'No podés desactivar tu propia cuenta.');
        }

        $user->update(['activo' => ! $user->activo]);

        $estado = $user->activo ? 'activada' : 'desactivada';

        return back()->with("exito", "Cuenta de {$user->name} {$estado}.");
    }

    // ====== asignar zonas a supervisores ======

    public function zonas(User $user)
    {
        Gate::authorize('zonas', User::class);

        if (! $user->isSupervisor()) {
            return back()->with('error', 'Solo se pueden asignar zonas a supervisores.');
        }

        return view('usuarios.zonas', [
            'supervisor' => $user,
            'zonas' => Zona::orderBy('nombre')->get(),
            'zonasAsignadas' => $user->zonaIds(),
            'tecnicosAsignados' => $user->tecnicoIds(),
            'todosTecnicos' => User::where('role', User::ROLE_TECNICO)->where('activo', true)->orderBy('name')->get(),
        ]);
    }

    public function zonasStore(Request $request, User $user)
    {
        Gate::authorize('zonas', User::class);

        if (! $user->isSupervisor()) {
            return back()->with('error', 'Solo se pueden asignar zonas a supervisores.');
        }

        $datos = $request->validate([
            'zonas' => ['array'],
            'zonas.*' => ['integer', 'exists:zonas,id'],
            'tecnicos' => ['array'],
            'tecnicos.*' => ['integer', 'exists:users,id'],
        ]);

        $zonaIds = array_values(array_unique(array_map('intval', $datos['zonas'] ?? [])));
        $tecnicoIds = array_values(array_unique(array_map('intval', $datos['tecnicos'] ?? [])));

        $user->zonasAsignadas()->delete();
        foreach ($zonaIds as $zonaId) {
            SupervisorZona::create([
                'supervisor_id' => $user->id, 'zona_id' => $zonaId, 'asignado_en' => now(),
            ]);
        }

        $user->tecnicosAsignados()->delete();
        foreach ($tecnicoIds as $tecnicoId) {
            SupervisorTecnico::create([
                'supervisor_id' => $user->id, 'tecnico_id' => $tecnicoId, 'asignado_en' => now(),
            ]);
        }

        return back()->with('exito', "Zonas y técnicos de {$user->name} actualizados.");
    }
}
