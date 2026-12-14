<?php

namespace App\Http\Controllers;

use App\Models\AuditoriaTrabajo;
use App\Models\AuditoriaUsuario;
use App\Models\ImportacionExcel;
use App\Models\Invitacion;
use App\Models\RegistroGps;
use App\Models\SupervisorTecnico;
use App\Models\SupervisorZona;
use App\Models\TecnicoSitio;
use App\Models\Ticket;
use App\Models\TicketAsignacion;
use App\Models\TicketComentario;
use App\Models\TicketFoto;
use App\Models\TicketHistorial;
use App\Models\User;
use App\Models\Zona;
use App\Services\InvitacionService;
use App\Services\UsuarioEstadoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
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
    public function index(Request $request)
    {
        Gate::authorize('viewAny', User::class);

        // Las bajas definitivas no se borran (conservan historial): solo se
        // ocultan del listado por defecto. ?bajas=1 las muestra (reincorporar, etc.).
        $verBajas = $request->boolean('bajas');

        $consulta = User::query();
        if (! $verBajas) {
            $consulta->where(function ($q) {
                $q->whereNull('estado_cuenta')
                    ->orWhere('estado_cuenta', '!=', User::ESTADO_BAJA_DEFINITIVA);
            });
        }

        $usuarios = $consulta->orderByDesc('role')->orderBy('name')->get();

        $invitacionesPorUsuario = Invitacion::whereIn('usuario_id', $usuarios->pluck('id')->all())
            ->orderByDesc('id')
            ->get()
            ->unique('usuario_id')
            ->keyBy('usuario_id');

        return view('usuarios.index', [
            'usuarios' => $usuarios,
            'invitacionesPorUsuario' => $invitacionesPorUsuario,
            'verBajas' => $verBajas,
            'totalBajas' => User::where('estado_cuenta', User::ESTADO_BAJA_DEFINITIVA)->count(),
        ]);
    }

    public function crear()
    {
        Gate::authorize('create', User::class);

        return view('usuarios.crear');
    }

    public function store(Request $request)
    {
        Gate::authorize('create', User::class);

        if ($mensaje = $this->mensajeSiCorreoEsDeBaja((string) $request->input('email'))) {
            throw ValidationException::withMessages(['email' => $mensaje]);
        }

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
            'email.unique' => 'Este correo ya está registrado por otra cuenta.',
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

    // ====== editar usuario ======

    public function editar(User $user)
    {
        Gate::authorize('update', $user);

        if ($user->id === auth()->id()) {
            return redirect()->route('usuarios.index')
                ->with('error', 'Tu propia cuenta se edita desde Mi perfil, no desde la administración de usuarios.');
        }

        return view('usuarios.editar', ['usuario' => $user]);
    }

    public function actualizar(Request $request, User $user)
    {
        Gate::authorize('update', $user);

        // Esta pantalla es de administracion de terceros: nadie se edita a si
        // mismo por aca (evita cambios de rol/permisos sobre la propia cuenta).
        if ($user->id === auth()->id()) {
            throw ValidationException::withMessages([
                'name' => 'No podés editar tu propia cuenta desde Administración de usuarios. Usá Mi perfil.',
            ]);
        }

        if ($mensaje = $this->mensajeSiCorreoEsDeBaja((string) $request->input('email'), $user->id)) {
            throw ValidationException::withMessages(['email' => $mensaje]);
        }

        $datos = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'in:admin,supervisor,tecnico,auditor'],
            'area' => [
                Rule::requiredIf(fn () => $request->input('role') === 'tecnico'),
                Rule::prohibitedIf(fn () => $request->input('role') !== 'tecnico'),
                'nullable',
                'in:mantenimiento,limpieza',
            ],
            'telefono' => ['nullable', 'string', 'max:40'],
        ], [
            'email.unique' => 'Este correo ya está registrado por otra cuenta.',
            'area.required' => 'El área es obligatoria para el técnico.',
            'area.prohibited' => 'El área solo puede asignarse a usuarios con rol Técnico.',
            'area.in' => 'El área seleccionada no es válida.',
        ]);

        $areaNueva = $datos['role'] === 'tecnico' ? ($datos['area'] ?? null) : null;

        // Guarda: no dejar el sistema sin administradores activos degradando
        // (rol) al ultimo admin activo.
        if ($user->isAdmin() && $user->puedeEntrar() && $datos['role'] !== User::ROLE_ADMIN) {
            $otrosAdmins = User::where('role', User::ROLE_ADMIN)
                ->where('activo', true)
                ->where('estado_cuenta', User::ESTADO_ACTIVA)
                ->where('id', '!=', $user->id)
                ->count();
            if ($otrosAdmins === 0) {
                throw ValidationException::withMessages([
                    'role' => 'No se puede dejar el sistema sin administradores activos.',
                ]);
            }
        }

        $cambios = [];
        foreach (['name' => $datos['name'], 'email' => $datos['email'], 'role' => $datos['role'], 'area' => $areaNueva, 'telefono' => $datos['telefono'] ?? null] as $campo => $valorNuevo) {
            if ((string) ($user->{$campo} ?? '') !== (string) ($valorNuevo ?? '')) {
                $cambios[$campo] = ['antes' => $user->{$campo}, 'despues' => $valorNuevo];
            }
        }

        $emailCambio = isset($cambios['email']);

        DB::transaction(function () use ($user, $datos, $areaNueva, $cambios) {
            $user->update([
                'name' => $datos['name'],
                'email' => $datos['email'],
                'role' => $datos['role'],
                'area' => $areaNueva,
                'telefono' => $datos['telefono'] ?? null,
            ]);

            if ($cambios !== []) {
                AuditoriaUsuario::create([
                    'usuario_id' => $user->id,
                    'administrador_id' => auth()->id(),
                    'accion' => 'editar_usuario',
                    'motivo' => 'Edición administrativa de la cuenta',
                    'detalles' => ['cambios' => $cambios],
                ]);
            }
        });

        $advertencia = null;

        // Si cambia el correo de una cuenta pendiente, la invitacion vigente
        // sirve para la direccion anterior: revocarla y generar/enviar una nueva.
        // Un fallo de SMTP no debe tirar un 500: la edicion ya quedo guardada.
        if ($emailCambio && $user->estado_cuenta === User::ESTADO_PENDIENTE) {
            try {
                foreach ($this->invitacionService->vigentesDeUsuario($user->id) as $vigente) {
                    $this->invitacionService->revocar($vigente->id, auth()->id());
                }
                $resultado = $this->invitacionService->crear([
                    'usuario_id' => $user->id,
                    'email' => $datos['email'],
                    'generado_por' => auth()->id(),
                    'motivo' => 'Reenvio tras cambio de correo en edicion administrativa',
                ]);
                $this->invitacionService->enviar($resultado['invitacion']->id, $resultado['token_plano']);
            } catch (\Throwable) {
                $advertencia = 'El usuario se actualizó, pero el correo de invitación no pudo enviarse al nuevo correo. Reenviá la invitación desde Invitaciones.';
            }
        }

        $redirect = redirect()->route('usuarios.index')
            ->with('exito', "Cuenta de {$datos['name']} actualizada.");

        if ($advertencia) {
            $redirect->with('advertencia', $advertencia);
        }

        return $redirect;
    }

    // ====== ciclo de vida (siempre por UsuarioEstadoService, nunca volteando activo) ======

    public function desactivar(Request $request, User $user)
    {
        Gate::authorize('desactivar', User::class);

        $datos = $request->validate([
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        return $this->transicionar($user, fn () => $this->usuarioEstadoService->desactivarTemporal($user->id, auth()->id(), $datos['motivo']), "Cuenta de {$user->name} desactivada temporalmente.");
    }

    public function reactivar(User $user)
    {
        Gate::authorize('reactivar', User::class);

        return $this->transicionar($user, fn () => $this->usuarioEstadoService->reactivarTemporal($user->id, auth()->id()), "Cuenta de {$user->name} reactivada.");
    }

    public function baja(Request $request, User $user)
    {
        Gate::authorize('darBaja', User::class);

        $datos = $request->validate([
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        return $this->transicionar($user, fn () => $this->usuarioEstadoService->darBajaDefinitiva($user->id, auth()->id(), $datos['motivo']), "Cuenta de {$user->name} dada de baja definitivamente (el historial se conserva).");
    }

    public function reincorporar(User $user)
    {
        Gate::authorize('reincorporar', User::class);

        return $this->transicionar($user, fn () => $this->usuarioEstadoService->reincorporar($user->id, auth()->id()), "Cuenta de {$user->name} reincorporada.");
    }

    // ====== invitaciones desde el listado (sin duplicar logica: todo via InvitacionService) ======

    public function reenviarInvitacion(User $user)
    {
        Gate::authorize('reenviarInvitacion', User::class);

        $invitacion = $this->invitacionService->ultimaReenviableDeUsuario($user->id);

        if (! $invitacion) {
            return back()->with('error', "{$user->name} no tiene una invitación vigente para reenviar.");
        }

        try {
            $resultado = $this->invitacionService->reenviar($invitacion->id, auth()->id());
        } catch (\Throwable) {
            return back()->with('error', 'No se pudo reenviar la invitación de ' . $user->name . '.');
        }

        try {
            $this->invitacionService->enviar($resultado['invitacion']->id, $resultado['token_plano']);
        } catch (\Throwable) {
            // La nueva invitacion quedo en pendiente (nunca marcada enviada si
            // el transporte fallo) y el reenvio ya esta auditado por el servicio.
            return back()
                ->with('exito', 'Se generó una nueva invitación para ' . $user->name . '.')
                ->with('advertencia', 'El correo no pudo enviarse al nuevo envío; la invitación quedó pendiente. Podés reintentarlo desde acá o desde Invitaciones.');
        }

        return back()->with('exito', 'Invitación reenviada a ' . $user->email . '.');
    }

    public function revocarInvitacion(User $user)
    {
        Gate::authorize('revocarInvitacion', User::class);

        $vigente = $this->invitacionService->vigentesDeUsuario($user->id)->first();

        if (! $vigente) {
            return back()->with('error', "{$user->name} no tiene una invitación vigente para revocar.");
        }

        $this->invitacionService->revocar($vigente->id, auth()->id());

        return back()->with('exito', 'Invitación de ' . $user->name . ' revocada.');
    }

    /**
     * Si el correo pertenece a una cuenta en baja definitiva, el mensaje debe
     * decirlo: esa persona ya existe y se reincorpora, no se duplica.
     */
    private function mensajeSiCorreoEsDeBaja(string $email, ?int $ignorarId = null): ?string
    {
        if ($email === '') {
            return null;
        }

        $baja = User::where('email', $email)
            ->where('estado_cuenta', User::ESTADO_BAJA_DEFINITIVA)
            ->when($ignorarId !== null, fn ($q) => $q->where('id', '!=', $ignorarId))
            ->first(['name']);

        if (! $baja) {
            return null;
        }

        return "Ya existe una cuenta dada de baja con este correo ({$baja->name}). Filtrá «Mostrar dados de baja» en Usuarios y reincorporala desde ahí, en lugar de crear una duplicada.";
    }

    private function transicionar(User $user, callable $operacion, string $mensajeExito)
    {
        try {
            $operacion();
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        // Una cuenta bloqueada no conserva invitaciones vigentes utilizables.
        $this->revocarInvitacionesVigentes($user);

        return back()->with('exito', $mensajeExito);
    }

    private function revocarInvitacionesVigentes(User $user): void
    {
        foreach ($this->invitacionService->vigentesDeUsuario($user->id) as $vigente) {
            try {
                $this->invitacionService->revocar($vigente->id, auth()->id());
            } catch (\Throwable) {
                // La transicion ya quedo auditada; revocar es limpieza secundaria.
            }
        }
    }

    // ====== eliminar (solo cuentas sin historial operativo) ======

    public function eliminar(User $user)
    {
        Gate::authorize('eliminar', $user);

        $bloqueos = $this->conteosBloqueantes($user);

        if ($bloqueos !== []) {
            $detalle = collect($bloqueos)->map(fn ($cant, $etiqueta) => "{$etiqueta}: {$cant}")->implode(' · ');

            return back()->withErrors([
                'eliminar' => "No se puede eliminar a {$user->name} porque tiene historial operativo ({$detalle}). Usá Desactivar o Baja definitiva para conservar la integridad y la trazabilidad.",
            ]);
        }

        // Ultimo admin activo: tampoco se elimina.
        if ($user->isAdmin() && $user->puedeEntrar()) {
            $otrosAdmins = User::where('role', User::ROLE_ADMIN)
                ->where('activo', true)
                ->where('estado_cuenta', User::ESTADO_ACTIVA)
                ->where('id', '!=', $user->id)
                ->count();
            if ($otrosAdmins === 0) {
                return back()->withErrors([
                    'eliminar' => 'No se puede eliminar al ultimo administrador activo.',
                ]);
            }
        }

        DB::transaction(function () use ($user) {
            $user = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            // Auditar ANTES de borrar (la FK es nullOnDelete: la fila sobrevive
            // con usuario_id en null y el snapshot en detalles).
            AuditoriaUsuario::create([
                'usuario_id' => $user->id,
                'administrador_id' => auth()->id(),
                'accion' => 'eliminar_usuario',
                'motivo' => 'Eliminacion fisica de cuenta sin historial operativo',
                'detalles' => [
                    'email_snapshot' => $user->email,
                    'name_snapshot' => $user->name,
                    'role_snapshot' => $user->role,
                    'area_snapshot' => $user->area,
                    'estado_snapshot' => $user->estado_cuenta,
                ],
            ]);

            // Limpieza previa de configuracion propia e invitaciones (cascade
            // borraria igual las propias; lo hacemos explicito).
            Invitacion::where('usuario_id', $user->id)->delete();
            SupervisorTecnico::where('supervisor_id', $user->id)->orWhere('tecnico_id', $user->id)->delete();
            SupervisorZona::where('supervisor_id', $user->id)->delete();
            TecnicoSitio::where('tecnico_id', $user->id)->delete();
            if (Schema::hasTable('password_reset_tokens')) {
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            }
            if (Schema::hasTable('notifications')) {
                // La tabla estandar de Laravel es polimorfica (notifiable_*), sin
                // user_id: filtrar por user_id tiraba un 500 en Postgres.
                if (Schema::hasColumn('notifications', 'user_id')) {
                    DB::table('notifications')->where('user_id', $user->id)->delete();
                } elseif (Schema::hasColumn('notifications', 'notifiable_id')) {
                    DB::table('notifications')
                        ->where('notifiable_type', User::class)
                        ->where('notifiable_id', $user->id)
                        ->delete();
                }
            }
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $user->delete();
        });

        return redirect()->route('usuarios.index')
            ->with('exito', 'Usuario eliminado definitivamente (no tenia historial operativo).');
    }

    /**
     * Conteos que bloquean el borrado fisico: historial operativo y relaciones
     * cuyo borrado en cascada perderia informacion de terceros.
     *
     * @return array<string, int>
     */
    private function conteosBloqueantes(User $user): array
    {
        $conteos = [
            'Tickets asignados' => TicketAsignacion::where('tecnico_id', $user->id)->count(),
            'Fotos subidas' => TicketFoto::where('user_id', $user->id)->count(),
            'Comentarios' => TicketComentario::where('user_id', $user->id)->count(),
            'Registros GPS' => RegistroGps::where('user_id', $user->id)->count(),
            'Auditorias realizadas' => AuditoriaTrabajo::where('auditor_id', $user->id)->count(),
            'Movimientos en historial de tickets' => TicketHistorial::where('user_id', $user->id)->count(),
            'Tickets resueltos/cerrados/importados' => Ticket::where('resuelto_por', $user->id)
                ->orWhere('cerrado_por', $user->id)
                ->orWhere('importado_por', $user->id)->count(),
            'Importaciones de Excel' => ImportacionExcel::where('usuario_id', $user->id)->count(),
            'Invitaciones generadas para otros' => Invitacion::where('generado_por', $user->id)
                ->where('usuario_id', '!=', $user->id)->count(),
        ];

        return array_filter($conteos, fn ($cant) => $cant > 0);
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
            'todosTecnicos' => User::where('role', User::ROLE_TECNICO)->activas()->orderBy('name')->get(),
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

        // A supervision solo entran tecnicos habilitados (nunca una baja).
        $tecnicoIds = array_values(array_intersect($tecnicoIds, User::whereIn('id', $tecnicoIds)
            ->where('role', User::ROLE_TECNICO)
            ->activas()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all()));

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
