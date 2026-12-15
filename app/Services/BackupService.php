<?php

namespace App\Services;

use App\Models\Backup;
use App\Models\ConfiguracionSistema;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Servicio de respaldo, restauración y reinicio del sistema.
 *
 * Soporta PostgreSQL (+ PostGIS), MySQL y SQLite. Los archivos de respaldo
 * se guardan exclusivamente de forma privada en el servidor.
 */
class BackupService
{
    private const DIR_BACKUPS = 'private/backups';

    /**
     * Columnas que definen la unicidad de cada tabla, usadas para sincronizar por
     * clave primaria / clave única (UPSERT / ON CONFLICT / ON DUPLICATE KEY UPDATE)
     * al restaurar. Importar la misma copia varias veces nunca duplica registros.
     */
    private const COLUMNAS_CONFLICTO = [
        'users' => ['id'],
        'zonas' => ['codigo'],
        'sitios' => ['nombre', 'provincia_codigo'],
        'clientes' => ['id'],
        'tickets' => ['id'],
        'ticket_asignaciones' => ['ticket_id', 'tecnico_id'],
        'ticket_comentarios' => ['id'],
        'ticket_fotos' => ['id'],
        'ticket_historial' => ['id'],
        'registros_gps' => ['id'],
        'consumibles_ticket' => ['id'],
        'articulos_inventario' => ['id'],
        'notifications' => ['id'],
        'auditoria_trabajos' => ['id'],
        'auditorias_usuarios' => ['id'],
        'contratos_sla' => ['id'],
        'alertas_sla' => ['ticket_id', 'tipo'],
        'supervisor_tecnicos' => ['supervisor_id', 'tecnico_id'],
        'supervisor_zonas' => ['supervisor_id', 'zona_id'],
        'importaciones_excel' => ['hash_archivo'],
        'invitaciones' => ['token_hash'],
        'configuraciones_sistema' => ['clave'],
        'backups' => ['nombre_archivo'],
        'password_reset_tokens' => ['email'],
        'sessions' => ['id'],
    ];

    /** Tablas internas de PostGIS que nunca se vuelcan, restauran ni cuentan. */
    private const TABLAS_POSTGIS_INTERNAS = [
        'spatial_ref_sys',
        'geometry_columns',
        'geography_columns',
        'raster_columns',
        'raster_overviews',
    ];

    /**
     * Columnas espaciales conocidas (geometry/geography) que se llenan mediante
     * trigger desde lat/lng. Se complementan dinámicamente en PostgreSQL.
     */
    private const COLUMNAS_ESPACIALES = [
        'registros_gps' => ['punto'],
        'sitios' => ['punto'],
    ];

    /** Tablas de movimientos operativos en orden seguro (hijas primero). */
    private const TABLAS_MOVIMIENTO = [
        'alertas_sla' => 'Alertas SLA',
        'ticket_historial' => 'Historial de tickets',
        'ticket_fotos' => 'Fotos de tickets',
        'ticket_comentarios' => 'Comentarios de tickets',
        'ticket_asignaciones' => 'Asignaciones de tickets',
        'consumibles_ticket' => 'Consumibles de ticket',
        'auditoria_trabajos' => 'Auditorías de trabajos',
        'tickets' => 'Tickets / Mesa de ayuda',
        'importaciones_excel' => 'Importaciones de Excel',
        'auditorias_usuarios' => 'Auditorías de usuarios',
        'registros_gps' => 'Registros GPS / Recorridos',
        'gastos' => 'Gastos / Historial',
        'articulos_inventario' => 'Insumos de inventario',
        'notifications' => 'Notificaciones',
    ];

    /** Tablas de datos maestros en orden seguro (dependientes primero). */
    private const TABLAS_MAESTROS = [
        'supervisor_tecnicos' => 'Supervisor-Técnico',
        'supervisor_zonas' => 'Supervisor-Zona',
        'contratos_sla' => 'Contratos SLA',
        'sitios' => 'Sitios',
        'zonas' => 'Zonas',
        'clientes' => 'Clientes',
    ];

    /**
     * Módulos disponibles para reinicio selectivo y sus tablas asociadas
     * en orden de eliminación (hijas primero) para respetar claves foráneas.
     */
    private const MODULOS_REINICIO = [
        'tickets' => [
            'etiqueta' => 'Tickets y relaciones',
            'tablas' => [
                'alertas_sla',
                'ticket_historial',
                'ticket_fotos',
                'ticket_comentarios',
                'ticket_asignaciones',
                'consumibles_ticket',
                'auditoria_trabajos',
                'tickets',
                'importaciones_excel',
            ],
        ],
        'registros_gps' => [
            'etiqueta' => 'Registros GPS / Recorridos',
            'tablas' => ['registros_gps'],
        ],
        'auditorias' => [
            'etiqueta' => 'Auditorías de usuarios',
            'tablas' => ['auditorias_usuarios'],
        ],
        'gastos' => [
            'etiqueta' => 'Gastos / Consumibles de ticket',
            'tablas' => ['consumibles_ticket'],
        ],
        'alertas_notificaciones' => [
            'etiqueta' => 'Alertas SLA y notificaciones',
            'tablas' => ['alertas_sla', 'notifications'],
        ],
    ];

    public function estadisticas(): array
    {
        $driver = DB::connection()->getDriverName();

        $tamanoMb = $this->tamanoBaseDatosMb($driver);
        $numTablas = $this->contarTablas($driver);
        $totalFilas = $this->contarFilasAproximadas();

        $archivos = $this->listarArchivosBackup();
        $cantBackups = count($archivos);
        $ultimoBackup = $cantBackups > 0 ? $archivos[0]['creado_en'] : null;

        return [
            'tamano_mb' => $tamanoMb,
            'num_tablas' => $numTablas,
            'total_registros' => $totalFilas,
            'cant_backups' => $cantBackups,
            'ultimo_backup' => $ultimoBackup,
            'archivos' => $archivos,
        ];
    }

    /**
     * Crea un backup de la base de datos.
     */
    public function crear(
        string $tipo = 'manual',
        bool $descargar = false,
        bool $comprimido = false,
        string $notas = ''
    ): array {
        $usuario = Auth::user();
        if (! $usuario instanceof User or ! $usuario->isAdmin()) {
            return ['ok' => false, 'error' => 'Solo el administrador puede crear respaldos.'];
        }

        try {
            Storage::makeDirectory(self::DIR_BACKUPS);

            $timestamp = now()->format('Ymd_His');
            $extension = $comprimido ? '.sql.gz' : '.sql';
            $nombreArchivo = "backup_{$tipo}_{$timestamp}{$extension}";
            $rutaRelativa = self::DIR_BACKUPS . '/' . $nombreArchivo;

            $contenido = $this->volcarBaseDeDatos($comprimido);

            if ($descargar) {
                $tamano = strlen($contenido);

                return [
                    'ok' => true,
                    'descarga' => true,
                    'contenido' => $contenido,
                    'nombre_archivo' => $nombreArchivo,
                    'tipo' => $tipo,
                    'comprimido' => $comprimido,
                    'tamano_bytes' => $tamano,
                    'mime' => $comprimido ? 'application/gzip' : 'application/sql',
                ];
            }

            Storage::put($rutaRelativa, $contenido);
            $tamano = Storage::size($rutaRelativa);

            Backup::create([
                'nombre_archivo' => $nombreArchivo,
                'tipo' => $tipo,
                'metodo' => 'servidor',
                'comprimido' => $comprimido,
                'tamano_bytes' => $tamano,
                'creado_por' => $usuario->id,
                'notas' => $notas,
            ]);

            $this->aplicarLimiteBackups();

            return [
                'ok' => true,
                'archivo' => $nombreArchivo,
                'tamano_bytes' => $tamano,
                'tipo' => $tipo,
                'comprimido' => $comprimido,
                'mensaje' => 'Respaldo creado correctamente.',
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Lista los archivos de backup guardados en el servidor (más recientes primero).
     */
    public function listarArchivosBackup(): array
    {
        $disco = Storage::disk('local');
        if (! $disco->exists(self::DIR_BACKUPS)) {
            return [];
        }

        $archivos = $disco->allFiles(self::DIR_BACKUPS);
        usort($archivos, fn($a, $b) => $disco->lastModified($b) <=> $disco->lastModified($a));

        $resultado = [];
        foreach ($archivos as $ruta) {
            $nombre = basename($ruta);
            $resultado[] = [
                'nombre_archivo' => $nombre,
                'tamano_bytes' => $disco->size($ruta),
                'tamano_legible' => $this->formatoBytes($disco->size($ruta)),
                'creado_en' => $disco->lastModified($ruta),
                'tipo' => str_contains($nombre, '_automatico_') ? 'automatico' : (str_contains($nombre, '_pre-reinicio_') ? 'pre-reinicio' : 'manual'),
                'comprimido' => str_ends_with($nombre, '.gz'),
            ];
        }

        return $resultado;
    }

    /**
     * Elimina un archivo de backup del servidor y su registro en BD.
     */
    public function eliminar(string $nombreArchivo): bool
    {
        $nombreSeguro = basename($nombreArchivo);
        $ruta = self::DIR_BACKUPS . '/' . $nombreSeguro;
        $backup = Backup::where('nombre_archivo', $nombreSeguro)->first();

        if (Storage::exists($ruta)) {
            Storage::delete($ruta);
        }

        if ($backup) {
            $backup->delete();
        }

        return true;
    }

    /**
     * Restaura un backup desde un archivo guardado en el servidor.
     */
    public function restaurarDesdeServidor(string $nombreArchivo): array
    {
        $nombreSeguro = basename($nombreArchivo);
        $ruta = self::DIR_BACKUPS . '/' . $nombreSeguro;

        if (! Storage::exists($ruta)) {
            return ['ok' => false, 'error' => 'El archivo de respaldo no existe en el servidor.'];
        }

        $contenido = Storage::get($ruta);
        $comprimido = str_ends_with($nombreSeguro, '.gz');

        return $this->restaurarConPrevencion($contenido, $comprimido, $nombreSeguro);
    }

    /**
     * Restaura un backup desde un archivo subido (contenido ya leído).
     */
    public function restaurarDesdeArchivo(string $contenido, bool $comprimido, string $nombreArchivo): array
    {
        return $this->restaurarConPrevencion($contenido, $comprimido, basename($nombreArchivo));
    }

    public function configurarAutomatico(string $frecuencia, int $conservar): void
    {
        ConfiguracionSistema::set('backup_frecuencia', $frecuencia);
        ConfiguracionSistema::set('backup_conservar', (string) $conservar);
    }

    public function obtenerConfiguracionAutomatico(): array
    {
        return [
            'frecuencia' => ConfiguracionSistema::get('backup_frecuencia', 'desactivado'),
            'conservar' => (int) ConfiguracionSistema::get('backup_conservar', 10),
        ];
    }

    public function chequearAutomatico(): ?array
    {
        $cfg = $this->obtenerConfiguracionAutomatico();
        $frecuencia = $cfg['frecuencia'];

        if ($frecuencia === 'desactivado') {
            return null;
        }

        $ultimoAutomatico = Backup::where('tipo', 'automatico')
            ->orderByDesc('creado_en')
            ->first();

        $hora = now();
        $debeCrear = false;

        if (! $ultimoAutomatico) {
            $debeCrear = true;
        } else {
            $ultimo = $ultimoAutomatico->creado_en;
            if ($frecuencia === 'diario' and $hora->diffInDays($ultimo) >= 1) {
                $debeCrear = true;
            } elseif ($frecuencia === 'semanal' and $hora->diffInDays($ultimo) >= 7) {
                $debeCrear = true;
            }
        }

        if (! $debeCrear) {
            return null;
        }

        return $this->crear('automatico', false, true, 'Respaldo automático programado');
    }

    /**
     * Limpia datos de movimiento dentro de una transacción.
     * Conserva sitios, clientes, equipos, usuarios, roles y configuraciones.
     */
    public function limpiarDatosMovimiento(): array
    {
        $driver = DB::connection()->getDriverName();
        $conteos = [];

        $this->desactivarForeignKeys($driver);

        try {
            DB::beginTransaction();

            foreach (self::TABLAS_MOVIMIENTO as $tabla => $etiqueta) {
                if (! Schema::hasTable($tabla)) {
                    continue;
                }

                $conteo = DB::table($tabla)->count();
                $this->vaciarTablaSegura($driver, $tabla);
                $conteos[$tabla] = ['etiqueta' => $etiqueta, 'eliminados' => $conteo];
            }

            $this->reiniciarAutoincrement();

            DB::commit();

            return [
                'ok' => true,
                'mensaje' => 'Datos de movimiento eliminados correctamente.',
                'conteos' => $conteos,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();

            return ['ok' => false, 'error' => $e->getMessage()];
        } finally {
            $this->reactivarForeignKeys($driver);
        }
    }

    /**
     * Limpia solo los módulos seleccionados para reinicio, dentro de una
     * transacción y respetando claves foráneas. Siempre conserva los usuarios
     * administradores y la configuración base.
     */
    public function limpiarModulosSeleccionados(array $modulos): array
    {
        $validos = array_keys(self::MODULOS_REINICIO);
        $modulos = array_values(array_unique(array_intersect($modulos, $validos)));
        if (empty($modulos)) {
            return ['ok' => false, 'error' => 'No se seleccionó ningún módulo válido.'];
        }

        $tablas = [];
        foreach ($modulos as $modulo) {
            foreach (self::MODULOS_REINICIO[$modulo]['tablas'] as $tabla) {
                if (! in_array($tabla, $tablas, true)) {
                    $tablas[] = $tabla;
                }
            }
        }

        $protegidas = ['users', 'configuraciones_sistema', 'sitios', 'zonas', 'clientes'];
        $tablas = array_values(array_diff($tablas, $protegidas));

        $driver = DB::connection()->getDriverName();
        $this->desactivarForeignKeys($driver);

        $conteos = [];
        try {
            DB::beginTransaction();

            foreach ($tablas as $tabla) {
                if (! Schema::hasTable($tabla)) {
                    continue;
                }
                $conteo = DB::table($tabla)->count();
                $this->vaciarTablaSegura($driver, $tabla);
                $conteos[$tabla] = ['eliminados' => (int) $conteo];
            }

            $this->reiniciarAutoincrement();

            DB::commit();

            return [
                'ok' => true,
                'mensaje' => 'Módulos seleccionados eliminados correctamente.',
                'conteos' => $conteos,
                'modulos' => $modulos,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();

            return ['ok' => false, 'error' => 'Error al eliminar módulos: ' . $e->getMessage()];
        } finally {
            $this->reactivarForeignKeys($driver);
        }
    }

    /**
     * Reinicio total (Nueva empresa): elimina movimientos, sitios, zonas,
     * clientes y todos los usuarios excepto el admin autenticado actual.
     */
    public function reinicioTotal(User $usuarioAdmin): array
    {
        $driver = DB::connection()->getDriverName();
        $this->desactivarForeignKeys($driver);

        try {
            DB::beginTransaction();

            foreach (self::TABLAS_MOVIMIENTO as $tabla => $etiqueta) {
                if (Schema::hasTable($tabla)) {
                    $this->vaciarTablaSegura($driver, $tabla);
                }
            }

            foreach (self::TABLAS_MAESTROS as $tabla => $etiqueta) {
                if (Schema::hasTable($tabla)) {
                    $this->vaciarTablaSegura($driver, $tabla);
                }
            }

            User::where('id', '!=', $usuarioAdmin->id)->delete();

            $this->reiniciarAutoincrement();

            DB::commit();

            return [
                'ok' => true,
                'mensaje' => 'Reinicio total completado. Se conservó solo el usuario administrador actual.',
            ];
        } catch (\Throwable $e) {
            DB::rollBack();

            return ['ok' => false, 'error' => $e->getMessage()];
        } finally {
            $this->reactivarForeignKeys($driver);
        }
    }

    /**
     * Crea un backup preventivo antes de reiniciar y luego ejecuta el reinicio solicitado.
     */
    public function reiniciarSistema(string $modo, User $usuarioAdmin, array $modulos = []): array
    {
        $backup = $this->crear('pre-reinicio', false, true, 'Backup preventivo antes de reinicio del sistema');

        if (! $backup['ok']) {
            return [
                'ok' => false,
                'error' => 'No se pudo crear el backup preventivo: ' . ($backup['error'] ?? 'desconocido'),
            ];
        }

        if ($modo === 'limpiar') {
            $reinicio = $this->limpiarDatosMovimiento();
        } elseif ($modo === 'selectivo') {
            $reinicio = $this->limpiarModulosSeleccionados($modulos);
        } else {
            $reinicio = $this->reinicioTotal($usuarioAdmin);
        }

        return [
            'ok' => $reinicio['ok'],
            'backup' => $backup,
            'reinicio' => $reinicio,
            'mensaje' => $reinicio['ok'] ? 'Sistema reiniciado correctamente.' : ($reinicio['error'] ?? 'Error al reiniciar.'),
            'error' => $reinicio['ok'] ? null : ($reinicio['error'] ?? null),
        ];
    }

    // ==================== Privados ====================

    private function restaurarConPrevencion(string $contenido, bool $comprimido, string $nombreArchivo): array
    {
        $usuario = Auth::user();
        if (! $usuario instanceof User or ! $usuario->isAdmin()) {
            return ['ok' => false, 'error' => 'Solo el administrador puede restaurar respaldos.'];
        }

        if ($comprimido) {
            $contenido = gzdecode($contenido);
            if ($contenido === false) {
                return ['ok' => false, 'error' => 'No se pudo descomprimir el archivo.'];
            }
        }

        $driver = DB::connection()->getDriverName();
        $formatoV2 = str_contains($contenido, '-- SNX_TABLE:');

        $previo = $this->crear('pre-reinicio', false, true, 'Backup preventivo antes de restauración de ' . $nombreArchivo);
        if (! $previo['ok']) {
            return [
                'ok' => false,
                'error' => 'No se pudo crear el respaldo preventivo: ' . ($previo['error'] ?? 'desconocido'),
            ];
        }

        $this->desactivarForeignKeys($driver);

        try {
            DB::beginTransaction();

            if ($formatoV2) {
                $this->aplicarVolcadoV2($contenido);
            } else {
                $this->aplicarVolcadoLegado($contenido);
            }

            if ($driver === 'pgsql') {
                $this->sincronizarSecuenciasPostgres();
            }

            Backup::create([
                'nombre_archivo' => $nombreArchivo,
                'tipo' => 'restauracion',
                'metodo' => 'servidor',
                'comprimido' => $comprimido,
                'tamano_bytes' => strlen($contenido),
                'creado_por' => $usuario->id,
                'notas' => 'Restauración desde ' . $nombreArchivo . ' (transaccional' . ($formatoV2 ? ', idempotente' : '') . ')',
            ]);

            DB::commit();

            return [
                'ok' => true,
                'mensaje' => 'Base de datos restaurada correctamente desde ' . $nombreArchivo . '.'
                    . ($formatoV2 ? ' Restauración idempotente aplicada.' : ''),
                'backup_preventivo' => $previo['archivo'] ?? null,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();

            return ['ok' => false, 'error' => 'Error al restaurar: ' . $e->getMessage()];
        } finally {
            $this->reactivarForeignKeys($driver);
        }
    }

    private function aplicarVolcadoV2(string $contenido): void
    {
        $bloques = $this->dividirBloquesVolcado($contenido);

        // 1. Ejecutar DELETE en orden inverso (tablas hijas primero, padres después)
        foreach (array_reverse($bloques, true) as $tabla => $sqlBloque) {
            if (in_array($tabla, self::TABLAS_POSTGIS_INTERNAS, true) or ! Schema::hasTable($tabla)) {
                continue;
            }

            $sentencias = array_filter(
                array_map('trim', preg_split('/;\s*(?=\n|$)/', $sqlBloque, -1, PREG_SPLIT_NO_EMPTY)),
                fn ($s) => $s !== '' and ! str_starts_with($s, '--')
            );

            foreach ($sentencias as $sentencia) {
                if (stripos($sentencia, 'DELETE FROM') === 0) {
                    DB::statement($sentencia . ';');
                }
            }
        }

        // 2. Ejecutar INSERT / UPSERT en orden directo (padres primero, hijas después)
        foreach ($bloques as $tabla => $sqlBloque) {
            if (in_array($tabla, self::TABLAS_POSTGIS_INTERNAS, true) or ! Schema::hasTable($tabla)) {
                continue;
            }

            $sentencias = array_filter(
                array_map('trim', preg_split('/;\s*(?=\n|$)/', $sqlBloque, -1, PREG_SPLIT_NO_EMPTY)),
                fn ($s) => $s !== '' and ! str_starts_with($s, '--')
            );

            foreach ($sentencias as $sentencia) {
                if (stripos($sentencia, 'DELETE FROM') !== 0) {
                    DB::statement($sentencia . ';');
                }
            }
        }
    }

    private function aplicarVolcadoLegado(string $contenido): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite' and str_starts_with($contenido, '-- SIGO-NEXO SQLite backup')) {
            $rutaDb = database_path('database.sqlite');
            $partes = explode("\n", $contenido, 5);
            $binario = $partes[4] ?? '';
            file_put_contents($rutaDb, $binario !== '' ? $binario : $contenido);

            return;
        }

        DB::unprepared($contenido);
    }

    private function dividirBloquesVolcado(string $contenido): array
    {
        $resultado = [];
        $lineas = explode("\n", $contenido);
        $actual = null;
        $buffer = [];
        foreach ($lineas as $linea) {
            if (preg_match('/^--\s*SNX_TABLE:\s*(\S+)/', $linea, $m)) {
                if ($actual !== null) {
                    $resultado[$actual] = implode("\n", $buffer);
                }
                $actual = $m[1];
                $buffer = [];
            } elseif (trim($linea) === '-- SNX_END') {
                if ($actual !== null) {
                    $resultado[$actual] = implode("\n", $buffer);
                }
                $actual = null;
                $buffer = [];
            } else {
                $buffer[] = $linea;
            }
        }

        return $resultado;
    }

    private function volcarBaseDeDatos(bool $comprimido): string
    {
        $driver = DB::connection()->getDriverName();
        $tablas = $this->tablasParaVolcar();

        $lineas = [];
        $lineas[] = '-- SIGO-NEXO Backup v2';
        $lineas[] = '-- Generado: ' . now()->toIso8601String();
        $lineas[] = '-- Motor: ' . $driver;
        $lineas[] = '';

        foreach ($tablas as $tabla) {
            if (in_array($tabla, self::TABLAS_POSTGIS_INTERNAS, true) or ! Schema::hasTable($tabla)) {
                continue;
            }
            $columnas = $this->obtenerColumnasTabla($tabla);
            if (empty($columnas)) {
                continue;
            }

            $columnasEspaciales = $this->obtenerColumnasEspaciales($driver, $tabla);
            $columnasSelect = array_values(array_diff($columnas, $columnasEspaciales));
            if (empty($columnasSelect)) {
                continue;
            }

            $filas = DB::table($tabla)->select($columnasSelect)->get();
            $lineas[] = '-- SNX_TABLE: ' . $tabla;
            $lineas[] = $this->sentenciaDelete($driver, $tabla);
            $lineas[] = $this->sentenciaUpsert($driver, $tabla, $columnasSelect, $filas);
            $lineas[] = '';
        }

        $lineas[] = '-- SNX_END';
        $contenido = implode("\n", $lineas);

        return $comprimido ? gzencode($contenido, 9) : $contenido;
    }

    /** Tablas que se incluyen en el volcado (en orden lógico padres primero). */
    private function tablasParaVolcar(): array
    {
        return [
            'zonas',
            'sitios',
            'clientes',
            'users',
            'contratos_sla',
            'articulos_inventario',
            'tickets',
            'ticket_asignaciones',
            'ticket_comentarios',
            'ticket_fotos',
            'ticket_historial',
            'consumibles_ticket',
            'registros_gps',
            'auditoria_trabajos',
            'alertas_sla',
            'supervisor_tecnicos',
            'supervisor_zonas',
            'importaciones_excel',
            'invitaciones',
            'auditorias_usuarios',
            'notifications',
            'configuraciones_sistema',
        ];
    }

    private function obtenerColumnasTabla(string $tabla): array
    {
        return Schema::getColumnListing($tabla);
    }

    /**
     * Detecta columnas PostGIS (geometry/geography) en PostgreSQL + las conocidas,
     * para evitar volcar WKB binario que se regenera automáticamente por trigger.
     */
    private function obtenerColumnasEspaciales(string $driver, string $tabla): array
    {
        $conocidas = self::COLUMNAS_ESPACIALES[$tabla] ?? [];

        if ($driver !== 'pgsql') {
            return $conocidas;
        }

        try {
            $cols = DB::select("
                SELECT column_name
                FROM information_schema.columns
                WHERE table_schema = 'public'
                  AND table_name = ?
                  AND udt_name IN ('geometry', 'geography')
            ", [$tabla]);

            $dinamicas = array_map(fn($c) => $c->column_name, $cols);

            return array_values(array_unique(array_merge($conocidas, $dinamicas)));
        } catch (\Throwable $e) {
            return $conocidas;
        }
    }

    private function sentenciaDelete(string $driver, string $tabla): string
    {
        return 'DELETE FROM ' . $this->identificador($driver, $tabla) . ';';
    }

    /**
     * Genera una sentencia INSERT idempotente (sin columnas espaciales WKB).
     */
    private function sentenciaUpsert(string $driver, string $tabla, array $columnasReales, Collection $filas): string
    {
        if ($filas->isEmpty() or empty($columnasReales)) {
            return '-- (sin filas)';
        }

        $colsSql = implode(', ', array_map(fn($c) => $this->identificador($driver, $c), $columnasReales));
        $filasSql = [];
        foreach ($filas as $fila) {
            $vals = [];
            foreach ($columnasReales as $col) {
                $vals[] = $this->valorSql($fila->$col);
            }
            $filasSql[] = '(' . implode(', ', $vals) . ')';
        }

        $insert = 'INSERT INTO ' . $this->identificador($driver, $tabla)
            . ' (' . $colsSql . ') VALUES ' . implode(",\n", $filasSql);

        $conflicto = $this->columnasConflicto($tabla);
        if (empty($conflicto)) {
            return $insert . ';';
        }

        $confSql = implode(', ', array_map(fn($c) => $this->identificador($driver, $c), $conflicto));
        $updateCols = array_diff($columnasReales, $conflicto);

        if (empty($updateCols)) {
            return $insert . ' ON CONFLICT (' . $confSql . ') DO NOTHING;';
        }

        if ($driver === 'pgsql' or $driver === 'sqlite') {
            $set = implode(', ', array_map(fn($c) => $this->identificador($driver, $c) . ' = EXCLUDED.' . $this->identificador($driver, $c), $updateCols));

            return $insert . ' ON CONFLICT (' . $confSql . ') DO UPDATE SET ' . $set . ';';
        }

        $set = implode(', ', array_map(fn($c) => $this->identificador($driver, $c) . ' = VALUES(' . $this->identificador($driver, $c) . ')', $updateCols));

        return $insert . ' ON DUPLICATE KEY UPDATE ' . $set . ';';
    }

    private function columnasConflicto(string $tabla): array
    {
        return self::COLUMNAS_CONFLICTO[$tabla] ?? [];
    }

    private function identificador(string $driver, string $nombre): string
    {
        if ($driver === 'mysql' or $driver === 'mariadb') {
            return '`' . $nombre . '`';
        }

        return '"' . $nombre . '"';
    }

    private function valorSql(mixed $valor): string
    {
        if ($valor === null) {
            return 'NULL';
        }
        if (is_bool($valor)) {
            return $valor ? 'true' : 'false';
        }
        if (is_int($valor) or is_float($valor)) {
            return (string) $valor;
        }

        return DB::getPdo()->quote((string) $valor);
    }

    private function vaciarTablaSegura(string $driver, string $tabla): void
    {
        if ($driver === 'pgsql') {
            DB::statement('DELETE FROM "' . $tabla . '"');
        } else {
            DB::table($tabla)->truncate();
        }
    }

    private function desactivarForeignKeys(string $driver): void
    {
        if ($driver === 'mysql' or $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        } elseif ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        }
        // En PostgreSQL se respeta el orden jerárquico de dependencias (no requiere superuser).
    }

    private function reactivarForeignKeys(string $driver): void
    {
        if ($driver === 'mysql' or $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        } elseif ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }

    private function tamanoBaseDatosMb(string $driver): float
    {
        try {
            if ($driver === 'sqlite') {
                $ruta = database_path('database.sqlite');

                return file_exists($ruta) ? round(filesize($ruta) / 1024 / 1024, 2) : 0.0;
            }

            if ($driver === 'pgsql') {
                $resultado = DB::selectOne('SELECT pg_database_size(?)/1024.0/1024.0 AS tamano_mb', [config('database.connections.pgsql.database')]);

                return round((float) ($resultado->tamano_mb ?? 0), 2);
            }

            if ($driver === 'mysql') {
                $resultado = DB::selectOne('SELECT SUM(data_length + index_length)/1024/1024 AS tamano_mb FROM information_schema.tables WHERE table_schema = ?', [config('database.connections.mysql.database')]);

                return round((float) ($resultado->tamano_mb ?? 0), 2);
            }
        } catch (\Throwable $e) {
            return 0.0;
        }

        return 0.0;
    }

    private function contarTablas(string $driver): int
    {
        try {
            if ($driver === 'sqlite') {
                return (int) DB::selectOne("SELECT COUNT(*) AS total FROM sqlite_master WHERE type='table'")->total;
            }
            if ($driver === 'pgsql') {
                $excluidas = "'" . implode("','", self::TABLAS_POSTGIS_INTERNAS) . "'";

                return (int) DB::selectOne("
                    SELECT COUNT(*) AS total
                    FROM information_schema.tables
                    WHERE table_schema = 'public'
                      AND table_type = 'BASE TABLE'
                      AND table_name NOT IN ({$excluidas})
                ")->total;
            }
            if ($driver === 'mysql') {
                return (int) DB::selectOne('SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = ?', [config('database.connections.mysql.database')])->total;
            }
        } catch (\Throwable $e) {
            return 0;
        }

        return 0;
    }

    private function contarFilasAproximadas(): int
    {
        $total = 0;
        $driver = DB::connection()->getDriverName();

        try {
            if ($driver === 'sqlite') {
                $tablas = DB::select("SELECT name AS tabla FROM sqlite_master WHERE type='table' AND name NOT IN ('migrations', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions')");
                foreach ($tablas as $t) {
                    try {
                        $c = DB::selectOne('SELECT COUNT(*) AS c FROM "' . $t->tabla . '"');
                        $total += (int) $c->c;
                    } catch (\Throwable $e) {
                    }
                }

                return $total;
            }

            if ($driver === 'pgsql') {
                $excluidas = "'" . implode("','", self::TABLAS_POSTGIS_INTERNAS) . "'";
                $filas = DB::select("
                    SELECT COALESCE(SUM(GREATEST(c.reltuples, 0)), 0) AS total
                    FROM pg_class c
                    JOIN pg_namespace n ON n.oid = c.relnamespace
                    WHERE n.nspname = 'public'
                      AND c.relkind = 'r'
                      AND c.relname NOT IN ({$excluidas})
                ");

                return (int) ($filas[0]->total ?? 0);
            }

            if ($driver === 'mysql') {
                $bd = config('database.connections.mysql.database');
                $filas = DB::select('
                    SELECT COALESCE(SUM(table_rows), 0) AS total
                    FROM information_schema.tables
                    WHERE table_schema = ?
                ', [$bd]);

                return (int) ($filas[0]->total ?? 0);
            }
        } catch (\Throwable $e) {
            return $total;
        }

        return $total;
    }

    private function aplicarLimiteBackups(): void
    {
        $conservar = (int) ConfiguracionSistema::get('backup_conservar', 10);
        if ($conservar <= 0) {
            return;
        }

        $backups = Backup::where('tipo', '!=', 'pre-reinicio')
            ->where('tipo', '!=', 'restauracion')
            ->orderByDesc('creado_en')
            ->get();

        if ($backups->count() > $conservar) {
            $sobrantes = $backups->slice($conservar);
            foreach ($sobrantes as $b) {
                $this->eliminar($b->nombre_archivo);
            }
        }
    }

    /**
     * Sincroniza secuencias SERIAL/IDENTITY en PostgreSQL tras restaurar filas con ID explícito.
     */
    private function sincronizarSecuenciasPostgres(): void
    {
        foreach ($this->tablasParaVolcar() as $tabla) {
            if (! Schema::hasTable($tabla) or ! Schema::hasColumn($tabla, 'id')) {
                continue;
            }

            try {
                $secuencia = DB::selectOne("SELECT pg_get_serial_sequence('public.{$tabla}', 'id') AS seq");
                if ($secuencia?->seq) {
                    $maxId = (int) (DB::table($tabla)->max('id') ?? 0);
                    if ($maxId > 0) {
                        DB::statement('SELECT setval(?, ?, true)', [$secuencia->seq, $maxId]);
                    } else {
                        DB::statement('SELECT setval(?, 1, false)', [$secuencia->seq]);
                    }
                }
            } catch (\Throwable $e) {
                // Ignorar tablas con UUID (como notifications)
            }
        }
    }

    private function reiniciarAutoincrement(): void
    {
        $driver = DB::connection()->getDriverName();

        $tablas = collect(self::TABLAS_MOVIMIENTO)
            ->merge(collect(self::TABLAS_MAESTROS))
            ->keys();

        foreach ($tablas as $tabla) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }

            try {
                if ($driver === 'mysql') {
                    DB::statement("ALTER TABLE `{$tabla}` AUTO_INCREMENT = 1");
                } elseif ($driver === 'pgsql' and Schema::hasColumn($tabla, 'id')) {
                    $secuencia = DB::selectOne("SELECT pg_get_serial_sequence('public.{$tabla}', 'id') AS seq");
                    if ($secuencia?->seq) {
                        DB::statement('SELECT setval(?, 1, false)', [$secuencia->seq]);
                    }
                }
            } catch (\Throwable $e) {
                // Ignorar tablas sin secuencia numérica
            }
        }
    }

    public function formatoBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024 * 1024) {
            return round($bytes / (1024 * 1024 * 1024), 2) . ' GB';
        }
        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024), 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }

        return $bytes . ' B';
    }
}
