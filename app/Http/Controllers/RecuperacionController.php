<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\RecuperacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Controlador de recuperación de contraseña (público, sin autenticación previa).
 *
 * Permite que un usuario solicite un enlace de recuperación, reciba un correo
 * y establezca una nueva contraseña para reactivar el acceso a su cuenta.
 */
class RecuperacionController extends Controller
{
    public function __construct(
        private RecuperacionService $recuperacionService
    ) {
    }

    /**
     * Mostrar el formulario para solicitar recuperación de contraseña.
     */
    public function solicitarMostrar()
    {
        return view('auth.solicitar-recuperacion');
    }

    /**
     * Solicitar recuperación de contraseña.
     *
     * Valida que el correo exista y la cuenta esté activa. Genera un token de
     * recuperación y lo envía por correo.
     */
    public function solicitar(Request $request)
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            $resultado = $this->recuperacionService->solicitar([
                'email' => $datos['email'],
                'motivo' => 'Solicitud de recuperación de contraseña',
            ]);
        } catch (ValidationException $e) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors($e->errors());
        }

        // Enviar correo de recuperación (síncrono, sin ShouldQueue)
        $urlRecuperacion = URL::temporarySignedRoute(
            'password.restablecer.mostrar',
            now()->addMinutes(60),
            ['token' => $resultado['token_plano'], 'email' => $resultado['usuario']->email]
        );

        Mail::to($datos['email'])->send(new \App\Mail\CodigoRecuperacion(
            $resultado['usuario']->name,
            $datos['email'],
            $urlRecuperacion,
            now()->addMinutes(60)
        ));

        return redirect()->route('password.solicitar.mostrar')
            ->with('exito', 'Si el correo existe en SIGO-NEXO y la cuenta está activa, recibirás un enlace para restablecer tu contraseña.');
    }

    /**
     * Mostrar el formulario para establecer una nueva contraseña.
     *
     * Valida el token y el email antes de mostrar el formulario.
     */
    public function restablecerMostrar(Request $request, string $token, string $email)
    {
        // Verificar que el token sea válido para este email
        if (! $this->recuperacionService->tokenValido($email, $token)) {
            return view('auth.recuperacion_invalida', [
                'motivo' => 'El enlace de recuperación es inválido, ha vencido o ya fue usado.',
            ]);
        }

        $usuario = User::where('email', $email)->first();

        if (! $usuario || ! $usuario->puedeEntrar()) {
            return view('auth.recuperacion_invalida', [
                'motivo' => 'La cuenta no está habilitada para recuperación de contraseña.',
            ]);
        }

        return view('auth.recuperacion_registrar', [
            'token' => $token,
            'email' => $email,
            'nombre' => $usuario->name,
        ]);
    }

    /**
     * Completar la recuperación de contraseña.
     */
    public function restablecer(Request $request, string $token, string $email)
    {
        $datos = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);

        try {
            $this->recuperacionService->completar([
                'token' => $datos['token'],
                'email' => $datos['email'],
                'password' => $datos['password'],
                'password_confirmation' => $datos['password_confirmation'],
            ]);

            return redirect()->route('login')
                ->with('exito', 'Tu contraseña ha sido restablecida correctamente. Ya puedes iniciar sesión.');
        } catch (ValidationException $e) {
            return redirect()->route('password.solicitar.mostrar')
                ->withInput($request->only('email'))
                ->withErrors($e->errors());
        }
    }
}
