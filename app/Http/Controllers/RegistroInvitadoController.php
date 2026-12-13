<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Invitacion;
use App\Services\InvitacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Controlador de registro por invitación (público, sin autenticación previa).
 *
 * Permite que el usuario invitado abra el enlace de invitación, defina su
 * propia contraseña y complete la activación de su cuenta.
 */
class RegistroInvitadoController extends Controller
{
    public function __construct(
        private InvitacionService $invitacionService
    ) {
    }

    /**
     * Mostrar el formulario para establecer la contraseña.
     *
     * El token se valida contra su hash almacenado. Si es inválido, vencido,
     * usado o revocado, se muestra un mensaje de error controlado.
     */
    public function mostrar(Request $request, string $token)
    {
        $tokenHash = hash('sha256', $token);

        $invitacion = Invitacion::where('token_hash', $tokenHash)
            ->whereIn('estado', Invitacion::ESTADOS_VIGENTES)
            ->first();

        if (! $invitacion) {
            return view('auth.invitacion_invalida', [
                'motivo' => 'El enlace de invitación es inválido, ha vencido, ya fue usado o fue revocado.',
            ]);
        }

        if ($invitacion->expira_en->isPast()) {
            $invitacion->estado = Invitacion::ESTADO_VENCIDA;
            $invitacion->save();

            return view('auth.invitacion_invalida', [
                'motivo' => 'La invitación ha vencido. Solicite una nueva invitación al administrador.',
            ]);
        }

        $usuario = User::where('id', $invitacion->usuario_id)->first();

        if (! $usuario) {
            return view('auth.invitacion_invalida', [
                'motivo' => 'No se encontró la cuenta asociada a esta invitación.',
            ]);
        }

        // Si el usuario ya fue activado o está bloqueado, mostrar error
        if ($usuario->estado_cuenta !== User::ESTADO_PENDIENTE) {
            return view('auth.invitacion_invalida', [
                'motivo' => 'La cuenta asociada a esta invitación no está en estado pendiente de activación.',
            ]);
        }

        return view('auth.invitacion_registrar', [
            'token' => $token,
            'email' => $invitacion->email,
            'nombre' => $usuario->name,
            'expira_en' => $invitacion->expira_en,
        ]);
    }

    /**
     * Canjear la invitación: establecer contraseña y activar la cuenta.
     */
    public function canjar(Request $request, string $token)
    {
        $datos = $request->validate([
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);

        try {
            $this->invitacionService->canjear([
                'token' => $datos['token'],
                'password' => $datos['password'],
                'password_confirmation' => $datos['password_confirmation'],
            ]);

            return redirect()->route('login')
                ->with('exito', 'Su cuenta ha sido activada correctamente. Ya puede iniciar sesión.');
        } catch (ValidationException $e) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors($e->errors());
        }
    }
}
