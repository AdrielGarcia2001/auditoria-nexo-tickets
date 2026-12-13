<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Revalida en cada solicitud que el usuario autenticado siga activo.
 * Si fue desactivado, termina la sesion (aunque haya iniciado antes de la
 * desactivacion) y redirige al login con un mensaje generico.
 *
 * Se aplica al grupo de middleware "web", por lo que cubre las rutas HTTP,
 * las solicitudes Livewire y la autenticacion de broadcasting.
 */
class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            // Releer el estado desde la base de datos (no confiar en la
            // instancia en memoria de la sesion ya iniciada).
            $usuarioActual = User::find($user->getKey());

            if (! $usuarioActual || ! $usuarioActual->puedeEntrar()) {
                Auth::logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => 'Tu sesión fue finalizada. Iniciá sesión de nuevo.']);
            }

            // Regla de seguridad: una cuenta pendiente, desactivada temporalmente
            // o dada de baja no puede acceder a rutas protegidas aunque tenga
            // una sesión válida en memoria.
            if ($usuarioActual->estaBloqueada()) {
                Auth::logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => 'Tu cuenta no está activa. Contactá al administrador.']);
            }
        }

        return $next($request);
    }
}
