<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Backup;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/** Backup, restauración y reinicio del sistema (solo administrador). */
class BackupController extends Controller
{
    public function __construct(
        private BackupService $backupService
    ) {
    }

    public function index(Request $request)
    {
        Gate::authorize('backup', User::class);

        $usuario = $request->user();
        $stats = $this->backupService->estadisticas();
        $config = $this->backupService->obtenerConfiguracionAutomatico();

        return view('admin.backups.index', compact('stats', 'config', 'usuario'));
    }

    public function crear(Request $request)
    {
        Gate::authorize('backup', User::class);

        $validador = Validator::make($request->all(), [
            'tipo' => ['sometimes', 'string', 'in:manual,automatico,pre-reinicio'],
            'descargar' => ['sometimes', 'boolean'],
            'comprimido' => ['sometimes', 'boolean'],
            'notas' => ['sometimes', 'string', 'max:255'],
        ]);

        if ($validador->fails()) {
            return back()->withErrors($validador)->withInput();
        }

        $tipo = $request->input('tipo', 'manual');
        $descargar = $request->boolean('descargar');
        $comprimido = $request->boolean('comprimido');
        $notas = $request->input('notas', '');

        $resultado = $this->backupService->crear($tipo, $descargar, $comprimido, $notas);

        if (! $resultado['ok']) {
            return back()->with('error', $resultado['error'] ?? 'Error al crear el respaldo.');
        }

        if (! empty($resultado['descarga'])) {
            return response($resultado['contenido'], 200, [
                'Content-Type' => $resultado['mime'],
                'Content-Disposition' => 'attachment; filename="' . $resultado['nombre_archivo'] . '"',
                'Content-Length' => strlen($resultado['contenido']),
            ]);
        }

        return back()->with('exito', $resultado['mensaje'] . ' (' . $this->backupService->formatoBytes($resultado['tamano_bytes']) . ')');
    }

    public function configurarAutomatico(Request $request)
    {
        Gate::authorize('backup', User::class);

        $validador = Validator::make($request->all(), [
            'frecuencia' => ['required', 'string', 'in:desactivado,diario,semanal'],
            'conservar' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        if ($validador->fails()) {
            return back()->withErrors($validador)->withInput();
        }

        $this->backupService->configurarAutomatico(
            $request->input('frecuencia'),
            (int) $request->input('conservar')
        );

        return back()->with('exito', 'Configuración de respaldo automático guardada.');
    }

    public function restaurarServidor(Request $request, string $nombreArchivo)
    {
        Gate::authorize('backup', User::class);

        $resultado = $this->backupService->restaurarDesdeServidor($nombreArchivo);

        if (! $resultado['ok']) {
            return back()->with('error', $resultado['error'] ?? 'Error al restaurar.');
        }

        return back()->with('exito', $resultado['mensaje']);
    }

    public function restaurarSubida(Request $request)
    {
        Gate::authorize('backup', User::class);

        $validador = Validator::make($request->all(), [
            'archivo' => ['required', 'file', 'mimes:sql,gz', 'max:100000'], // hasta 100 MB
            'confirmar' => ['required', 'string', 'in:CONFIRMO'],
        ]);

        if ($validador->fails()) {
            return back()->withErrors($validador)->withInput();
        }

        $archivo = $request->file('archivo');
        $nombreOriginal = $archivo->getClientOriginalName();
        $comprimido = str_ends_with(strtolower($nombreOriginal), '.gz');

        $contenido = file_get_contents($archivo->getRealPath());

        $resultado = $this->backupService->restaurarDesdeArchivo($contenido, $comprimido, $nombreOriginal);

        if (! $resultado['ok']) {
            return back()->with('error', $resultado['error'] ?? 'Error al restaurar.');
        }

        return back()->with('exito', $resultado['mensaje']);
    }

    public function eliminar(Request $request, string $nombreArchivo)
    {
        Gate::authorize('backup', User::class);

        $this->backupService->eliminar($nombreArchivo);

        return back()->with('exito', 'Respaldo eliminado.');
    }

    public function reiniciar(Request $request)
    {
        Gate::authorize('backup', User::class);

        $validador = Validator::make($request->all(), [
            'modo' => ['required', 'string', 'in:limpiar,total,selectivo'],
            'confirmar' => ['required', 'string', 'in:CONFIRMAR'],
            'modulos' => ['sometimes', 'array'],
            'modulos.*' => ['sometimes', 'string', 'in:tickets,registros_gps,auditorias,gastos,alertas_notificaciones'],
        ]);

        if ($validador->fails()) {
            return back()->withErrors($validador)->withInput();
        }

        $usuario = $request->user();
        $modulos = $request->input('modulos', []);

        // Modo selectivo requiere al menos un módulo
        if ($request->input('modo') === 'selectivo' && empty($modulos)) {
            return back()->withErrors(['modulos' => 'Selecciona al menos un módulo para reiniciar.'])->withInput();
        }

        $resultado = $this->backupService->reiniciarSistema($request->input('modo'), $usuario, $modulos);

        if (! $resultado['ok']) {
            return back()->with('error', $resultado['error'] ?? 'Error al reiniciar el sistema.');
        }

        $mensaje = $resultado['mensaje'];
        if (! empty($resultado['backup']['archivo'])) {
            $mensaje .= ' Backup preventivo: ' . $resultado['backup']['archivo'];
        }
        if (! empty($resultado['reinicio']['conteos'])) {
            $totalEliminados = array_sum(array_column($resultado['reinicio']['conteos'], 'eliminados'));
            $mensaje .= " Registros eliminados: {$totalEliminados}.";
        }

        return back()->with('exito', $mensaje);
    }
}
