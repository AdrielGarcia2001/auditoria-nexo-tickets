<?php

namespace App\Livewire;

use App\Models\ImportacionExcel;
use App\Models\Ticket;
use App\Services\Importacion\ImportadorTickets;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Importador de tickets desde Excel (.xlsx) o export de Google Sheets.
 * El mismo archivo no se puede subir dos veces (hash).
 * Tickets nuevos se insertan; tickets con cambios se actualizan.
 */
class ImportadorExcel extends Component
{
    use WithFileUploads;

    public ?\Livewire\Features\SupportFileUploads\TemporaryUploadedFile $archivo = null;

    public ?string $hashArchivo = null;

    /** @var array<string, int> hojas del archivo => filas */
    public array $hojas = [];

    /** @var array<int, string> hojas seleccionadas para importar */
    public array $hojasSeleccionadas = [];

    /** @var array<int, string> encabezados tal cual el Excel */
    public array $columnas = [];

    /** @var array<int, array> primeras filas para el preview */
    public array $filas = [];

    public int $totalFilas = 0;
    public int $filasMostradas = 0;
    public int $ignoradas = 0;
    public int $duplicados = 0;
    public int $nuevos = 0;
    public int $modificados = 0;
    public int $sinCambios = 0;

    #[Locked]
    public ?string $tokenPreview = null;

    /** @var array{importados:int, fallidos:array<int,string>}|null */
    public ?array $resultado = null;

    public bool $importando = false;

    private const MAX_PREVIEW = 100;

    public function mount(): void
    {
        Gate::authorize('import', ImportacionExcel::class);
    }

    protected function rules(): array
    {
        return ['archivo' => ['required', 'file', 'mimes:xlsx,csv', 'max:102400']];
    }

    protected function messages(): array
    {
        return [
            'archivo.required' => 'Elegí un archivo .xlsx.',
            'archivo.mimes' => 'Solo se aceptan archivos .xlsx o .csv.',
            'archivo.max' => 'El archivo supera el máximo permitido (100 MB).',
        ];
    }

    public function updatedArchivo(): void
    {
        $this->validate();

        $ruta = $this->archivo->getRealPath();

        $this->hashArchivo = hash_file('sha256', $ruta);

        $yaImportado = ImportacionExcel::yaImportado($this->hashArchivo);
        if ($yaImportado) {
            $this->addError('archivo', 'Este archivo ya se importó anteriormente ('.$yaImportado->importado_at?->format('d/m/Y H:i').'). No se puede subir dos veces.');
            $this->resetArchivo();
            return;
        }

        try {
            $this->hojas = (array) $this->importador()->hojas($ruta);
        } catch (\Throwable $e) {
            $this->addError('archivo', 'No se pudo leer el archivo: '.$e->getMessage());
            return;
        }

        // Auto-seleccionar hojas de tickets; si ninguna coincide, la primera hoja
        $hojasTicket = collect(ImportadorTickets::HOJAS_TICKETS)
            ->filter(fn ($h) => isset($this->hojas[$h]))
            ->keys()
            ->all();

        $this->hojasSeleccionadas = $hojasTicket !== []
            ? $hojasTicket
            : ([array_key_first($this->hojas) ?? null]);
        $this->hojasSeleccionadas = array_values(array_filter($this->hojasSeleccionadas));

        $this->resultado = null;
        $this->prepararPreview($ruta);
    }

    public function toggleHoja(string $hoja): void
    {
        if (! isset($this->hojas[$hoja])) {
            return;
        }

        if (in_array($hoja, $this->hojasSeleccionadas, true)) {
            $this->hojasSeleccionadas = array_values(array_diff($this->hojasSeleccionadas, [$hoja]));
        } else {
            $this->hojasSeleccionadas[] = $hoja;
            $this->hojasSeleccionadas = array_values(array_unique($this->hojasSeleccionadas));
        }

        $this->resultado = null;

        $ruta = $this->archivo?->getRealPath();

        if (! $ruta || ! is_file($ruta)) {
            $this->resetArchivo();
            $this->addError('archivo', 'El archivo ya no está disponible, subilo de nuevo.');
            return;
        }

        if (count($this->hojasSeleccionadas) > 0) {
            $this->prepararPreview($ruta);
        } else {
            $this->columnas = [];
            $this->filas = [];
            $this->totalFilas = 0;
            $this->filasMostradas = 0;
            $this->tokenPreview = null;
        }
    }

    public function importar(): void
    {
        if (count($this->hojasSeleccionadas) === 0 || ! $this->hashArchivo) {
            return;
        }

        $this->importando = true;

        try {
            $totalImportados = 0;
            $totalModificados = 0;
            $totalSinCambios = 0;
            $totalFilasProcesadas = 0;
            $todosFallidos = [];

            foreach ($this->hojasSeleccionadas as $hoja) {
                $ruta = $this->archivo?->getRealPath();
                if (! $ruta || ! is_file($ruta)) {
                    $this->resetArchivo();
                    $this->addError('archivo', 'El archivo ya no está disponible, subilo de nuevo.');
                    return;
                }

                $datos = $this->importador()->parsear($ruta, $hoja);
                $filas = $datos['filas'] ?? [];
                $totalFilasProcesadas += count($filas);

                // clasificar: nuevos | modificados (con cambios) | sin cambios
                $nuevos = [];
                $modificados = [];
                $sinCambios = 0;

                foreach ($filas as $fila) {
                    $numeroOrden = $fila['numero_orden'] ?? '';
                    $ubicacion = $fila['ubicacion'] ?? '';
                    $fechaEntrada = $fila['fecha_entrada'] ?? null;

                    $existe = Ticket::query()
                        ->where('numero_orden', $numeroOrden)
                        ->when($ubicacion, fn ($q) => $q->where('ubicacion', $ubicacion))
                        ->when($fechaEntrada, fn ($q) => $q->whereDate('fecha_entrada', $fechaEntrada))
                        ->first();

                    if (! $existe) {
                        $nuevos[] = $fila;
                    } elseif ($this->importador()->esIgual($existe, $fila)) {
                        $sinCambios++;
                    } else {
                        $modificados[] = ['ticket' => $existe, 'fila' => $fila, 'hoja' => $hoja];
                    }
                }

                $resultado = $this->importador()->importar(
                    $nuevos,
                    auth()->user(),
                    $hoja
                );

                $cambiosAplicados = 0;
                foreach ($modificados as $item) {
                    try {
                        if ($this->importador()->aplicarCambios(
                            $item['ticket'],
                            $item['fila'],
                            auth()->user(),
                            $item['hoja']
                        )) {
                            $cambiosAplicados++;
                        }
                    } catch (\Throwable $e) {
                        $todosFallidos[] = $e->getMessage();
                    }
                }

                $totalImportados += $resultado['importados'];
                $totalModificados += $cambiosAplicados;
                $totalSinCambios += $sinCambios;
                $todosFallidos = array_merge($todosFallidos, $resultado['fallidos'] ?? []);
            }

            ImportacionExcel::create([
                'nombre_archivo' => $this->archivo?->getClientOriginalName() ?? 'archivo.xlsx',
                'hash_archivo' => $this->hashArchivo,
                'usuario_id' => auth()->id(),
                'total_filas' => $totalFilasProcesadas,
                'importados' => $totalImportados,
                'importado_at' => now(),
            ]);

            $this->resultado = [
                'importados' => $totalImportados,
                'modificados' => $totalModificados,
                'sin_cambios' => $totalSinCambios,
                'fallidos' => $todosFallidos,
            ];

            $this->nuevos = $totalImportados;
            $this->modificados = $totalModificados;
            $this->sinCambios = $totalSinCambios;

            @unlink($this->rutaDatos());
        } catch (\Throwable $e) {
            report($e);
            $this->addError('archivo', 'Error al importar: '.$e->getMessage());
        } finally {
            $this->importando = false;
        }
    }

    public function reiniciar(): void
    {
        if ($this->tokenPreview) {
            try {
                $this->leerDatosPreview();
                @unlink($this->rutaDatos());
            } catch (\Throwable $e) {
                $this->addError('archivo', $e->getMessage());
                return;
            }
        }

        $this->reset(['archivo', 'hojas', 'hojasSeleccionadas', 'columnas', 'filas',
            'totalFilas', 'ignoradas', 'duplicados', 'tokenPreview', 'resultado',
            'nuevos', 'modificados', 'sinCambios', 'hashArchivo']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.importador-excel');
    }

    /** Devuelve el campo del sistema correspondiente a un encabezado del Excel. */
    public function campoDe(string $columna): string
    {
        $normalizada = preg_replace('/\s+/u', ' ', mb_strtolower(trim(str_replace('°', '', $columna)), 'UTF-8'));
        $mapa = [
            'n orden' => 'numero_orden', 'orden' => 'numero_orden',
            'clase orden' => 'clase_orden', 'fecha entrada' => 'fecha_entrada',
            'grupo planificador' => 'grupo_planificador', 'texto breve' => 'texto_breve',
            'ubicacion' => 'ubicacion', 'prioridad' => 'prioridad', 'estado' => 'estado',
        ];

        return $mapa[$normalizada] ?? $normalizada;
    }

    // ====== internos ======

    private function importador(): ImportadorTickets
    {
        return app(ImportadorTickets::class);
    }

    private function prepararPreview(string $ruta): void
    {
        try {
            $parseo = $this->importador()->parsear($ruta, (string) ($this->hojasSeleccionadas[0] ?? ''));
        } catch (\Throwable $e) {
            $this->addError('archivo', $e->getMessage());
            return;
        }

        $this->columnas = $parseo['columnas'];
        $this->totalFilas = count($parseo['filas']);
        $this->ignoradas = $parseo['ignoradas'];
        $this->duplicados = collect($parseo['filas'])->where('_duplicado', true)->count();
        $this->filas = array_slice($parseo['filas'], 0, self::MAX_PREVIEW);
        $this->filasMostradas = count($this->filas);

        $this->tokenPreview = $this->tokenPreview ?: bin2hex(random_bytes(16));
        $directorio = storage_path('app/imports');
        if (! is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }
        file_put_contents(
            $this->rutaDatos(),
            json_encode([
                'filas' => $parseo['filas'],
                'hoja' => ($this->hojasSeleccionadas[0] ?? null),
                'usuario_id' => auth()->id(),
            ], JSON_UNESCAPED_UNICODE)
        );

        $this->limpiarPreviewsViejos();
    }

    private function rutaDatos(): string
    {
        if (! preg_match('~^[a-f0-9]{32}$~', $this->tokenPreview ?? '')) {
            throw new \InvalidArgumentException('Token de vista previa inválido.');
        }

        return storage_path('app/imports/'.$this->tokenPreview.'.json');
    }

    /** Lee el archivo de preview verificando que pertenece al usuario autenticado. */
    private function leerDatosPreview(): array
    {
        $token = $this->tokenPreview ?? '';

        if (! preg_match('~^[a-f0-9]{32}$~', $token)) {
            throw new \InvalidArgumentException('Token de vista previa inválido.');
        }

        $ruta = storage_path('app/imports/'.$token.'.json');

        if (! is_file($ruta)) {
            throw new \InvalidArgumentException('Vista previa no encontrada.');
        }

        $contenido = json_decode((string) file_get_contents($ruta), true) ?? [];

        if (! isset($contenido['usuario_id']) || (int) $contenido['usuario_id'] !== auth()->id()) {
            throw new \InvalidArgumentException('No tenés permiso para acceder a esta vista previa.');
        }

        return $contenido;
    }

    private function resetArchivo(): void
    {
        $this->reset(['archivo', 'hojas', 'hojasSeleccionadas', 'columnas', 'filas',
            'totalFilas', 'ignoradas', 'duplicados', 'tokenPreview',
            'nuevos', 'modificados', 'sinCambios', 'hashArchivo']);
        $this->resetValidation();
    }

    /** Borra previews de mas de 2 horas (higiene). */
    private function limpiarPreviewsViejos(): void
    {
        foreach (glob(storage_path('app/imports/*.json')) ?: [] as $archivo) {
            if (filemtime($archivo) < now()->subHours(2)->getTimestamp()) {
                @unlink($archivo);
            }
        }
    }
}
