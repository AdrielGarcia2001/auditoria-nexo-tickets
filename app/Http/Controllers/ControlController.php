<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;

/** Panel de CONTROL del administrador: estados y progreso de los tickets (solo lectura). */
class ControlController extends Controller
{
    public function __invoke(Request $request)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Este panel es solo para el administrador.');
        }

        $total = Ticket::count();

        $porEstado = [
            Ticket::NUEVO => Ticket::where('estado_workflow', Ticket::NUEVO)->count(),
            Ticket::RESUELTO => Ticket::where('estado_workflow', Ticket::RESUELTO)->count(),
            Ticket::CERRADO => Ticket::where('estado_workflow', Ticket::CERRADO)->count(),
        ];
        foreach ($porEstado as $estado => $cantidad) {
            $porEstado[$estado] = [
                'cantidad' => $cantidad,
                'porcentaje' => $total > 0 ? round($cantidad / $total * 100, 1) : 0,
            ];
        }

        $porTipo = [
            'correctivo' => Ticket::where('tipo', 'correctivo')->count(),
            'preventivo' => Ticket::where('tipo', 'preventivo')->count(),
        ];
        foreach ($porTipo as $tipo => $cantidad) {
            $porTipo[$tipo] = [
                'cantidad' => $cantidad,
                'porcentaje' => $total > 0 ? round($cantidad / $total * 100, 1) : 0,
            ];
        }

        // Sin zonas en la operacion: el alcance del supervisor es provincial
        // (config/nexo.php), igual que Ticket::porRol para todo el sistema.
        $porSupervisor = User::where('role', User::ROLE_SUPERVISOR)->where('activo', true)->orderBy('name')->get()
            ->map(fn ($sup) => [
                'nombre' => $sup->name,
                'tecnicos' => count($sup->tecnicoIds()),
                'tickets' => Ticket::porRol($sup)->count(),
            ]);

        $recientes = Ticket::with(['sitio', 'tecnicos'])
            ->latest('fecha_entrada')
            ->limit(15)
            ->get(['id', 'numero_orden', 'texto_breve', 'estado_workflow', 'prioridad', 'fecha_entrada', 'sitio_id']);

        return view('control.index', compact('total', 'porEstado', 'porTipo', 'porSupervisor', 'recientes'));
    }
}
