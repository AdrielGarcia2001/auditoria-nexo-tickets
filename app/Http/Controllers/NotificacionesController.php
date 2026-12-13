<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Notificaciones propias del usuario autenticado (base de datos).
 * Solo se listan y marcan las del usuario actual: no hay forma de
 * acceder a notificaciones ajenas por manipulacion de parametros.
 */
class NotificacionesController extends Controller
{
    public function index()
    {
        $notificaciones = Auth::user()->notifications()
            ->latest()
            ->paginate(30);

        return view('notificaciones.index', compact('notificaciones'));
    }

    public function marcarLeida(Request $request, string $id)
    {
        $notificacion = Auth::user()->notifications()->findOrFail($id);
        $notificacion->markAsRead();

        return back()->with('exito', 'Notificacion marcada como leida.');
    }

    public function marcarTodasLeidas(Request $request)
    {
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('exito', 'Todas las notificaciones fueron marcadas como leidas.');
    }
}
