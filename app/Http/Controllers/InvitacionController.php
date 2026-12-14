<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Invitacion;
use App\Services\InvitacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Controlador de gestión de invitaciones (solo administradores).
 *
 * Gestiona el listado, reenvío y revocación de invitaciones existentes.
 * La creación de usuarios con invitación se realiza en UsuariosController.
 */
class InvitacionController extends Controller
{
    public function __construct(
        private InvitacionService $invitacionService
    ) {
    }

    /**
     * Listar invitaciones.
     */
    public function index()
    {
        Gate::authorize('verEstadoInvitacion', User::class);

        $invitaciones = Invitacion::with(['usuario', 'generadoPor'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('usuarios.invitaciones.index', compact('invitaciones'));
    }

    /**
     * Reenviar una invitación vigente.
     * Invalida el token anterior y genera uno nuevo.
     */
    public function reenviar(Request $request, Invitacion $invitacion)
    {
        Gate::authorize('reenviarInvitacion', User::class);

        $resultado = $this->invitacionService->reenviar($invitacion->id, auth()->id());

        // Enviar correo de invitación y marcar como enviada solo si el transporte lo acepta.
        // Si SMTP/Brevo falla, la nueva invitacion queda en pendiente (nunca se marca
        // enviada) y se avisa con flash ambar en lugar de tirar un 500.
        try {
            $this->invitacionService->enviar($resultado['invitacion']->id, $resultado['token_plano']);
        } catch (\Throwable) {
            return back()
                ->with('exito', 'Se generó una nueva invitación.')
                ->with('advertencia', 'El correo no pudo enviarse; la invitación quedó pendiente. Podés reintentarlo desde acá.');
        }

        return back()->with('exito', 'Invitación reenviada correctamente.');
    }

    /**
     * Revocar una invitación vigente.
     */
    public function revocar(Request $request, Invitacion $invitacion)
    {
        Gate::authorize('revocarInvitacion', User::class);

        $this->invitacionService->revocar($invitacion->id, auth()->id());

        return back()->with('exito', 'Invitación revocada.');
    }
}
