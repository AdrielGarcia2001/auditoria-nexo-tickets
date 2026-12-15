<?php

namespace App\Livewire;

use App\Models\ArticuloInventario;
use App\Models\AuditoriaTrabajo;
use App\Models\ConsumibleTicket;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\TicketComentario;
use App\Models\TicketFoto;
use App\Models\TicketHistorial;
use App\Models\User;
use App\Jobs\SincronizarFotoDrive;
use App\Notifications\ObservacionTicketAuditoria;
use App\Services\Google\GoogleDriveService;
use App\Services\Tickets\FlujoTicketService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Ficha completa del ticket: campos del Excel + workflow + fotos + insumos. */
class DetalleTicket extends Component
{
    use WithFileUploads;

    public int $ticketId;

    public bool $mostrarResolver = false;
    public string $comentarioResolucion = '';

    public bool $mostrarCerrar = false;
    public string $comentarioCierre = '';

    public bool $mostrarReabrir = false;
    public string $motivoReapertura = '';
    public bool $convertirACorrectivo = false;

    public bool $mostrarAsignar = false;
    /** @var array<int, int> */
    public array $tecnicosSeleccionados = [];

    public string $nuevoComentario = '';

    // ====== auditoria de trabajo (solo auditor) ======
    public bool $mostrarAuditoria = false;
    public string $auditoriaResultado = AuditoriaTrabajo::RESULTADO_CONFORME;
    public string $auditoriaObservaciones = '';
    public bool $auditoriaNotificar = true;

    // ====== edicion de datos del ticket (admin y supervisor) ======
    public bool $mostrarEditar = false;
    public string $edit_texto_breve = '';
    public string $edit_descripcion = '';
    public string $edit_ubicacion = '';
    public string $edit_calle = '';
    public string $edit_prioridad = '';
    public string $edit_comentarios = '';
    public string $edit_clase_orden = '';
    public string $edit_fecha_entrada = '';
    public string $edit_fin_extrema = '';
    public string $edit_provincia_codigo = '';

    /** Provincias del modal de edicion: codigo => nombre visible (sin exponer el codigo). */
    public const PROVINCIAS = [
        'A36' => 'FORMOSA',
        'A32' => 'CHACO',
        'A33' => 'CORRIENTES',
        'A34' => 'ENTRE RÍOS',
        'A35' => 'MISIONES',
    ];

    /** @var array<int, string> */
    public array $sugerenciasUbicacion = [];
    /** @var array<int, string> */
    public array $sugerenciasCalle = [];

    // ====== insumos / consumibles ======
    public $articuloId = null;
    public int $cantidad = 1;

    // ====== fotos (seleccion galeria multiple + captura de camara) ======
    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $fotos = [];

    public ?\Livewire\Features\SupportFileUploads\TemporaryUploadedFile $fotoCamara = null;

    /** @var array<int, array{nombre: string, estado: string, mensaje: string}> */
    public array $resultadoLote = [];

    public ?string $exito = null;
    public ?string $errorAccion = null;

    public function mount(int $ticketId): void
    {
        $this->ticketId = $ticketId;
        $ticket = $this->ticket();
        Gate::authorize('view', $ticket);
        $this->tecnicosSeleccionados = $ticket->tecnicos()->pluck('users.id')->all();
    }

    // ======================================================================
    //  EDICION DE DATOS (admin y supervisor)
    // ======================================================================

    /** Abre el modal de edicion con los valores actuales del ticket. */
    public function abrirEditar(): void
    {
        $t = $this->ticket();
        Gate::authorize('update', $t);

        $this->edit_texto_breve = (string) ($t->texto_breve ?? '');
        $this->edit_descripcion = (string) ($t->descripcion ?? '');
        $this->edit_ubicacion = (string) ($t->ubicacion ?? '');
        $this->edit_calle = (string) ($t->calle ?? '');
        $this->edit_prioridad = (string) ($t->prioridad ?? '');
        $this->edit_comentarios = (string) ($t->comentarios ?? '');
        $this->edit_clase_orden = (string) ($t->clase_orden ?? '');
        $this->edit_fecha_entrada = $t->fecha_entrada?->format('Y-m-d') ?? '';
        $this->edit_fin_extrema = $t->fin_extrema?->format('Y-m-d') ?? '';
        $this->edit_provincia_codigo = (string) ($t->provincia_codigo ?? '');

        $this->sugerenciasUbicacion = $this->valoresFrecuentes('ubicacion');
        $this->sugerenciasCalle = $this->valoresFrecuentes('calle');

        $this->mostrarEditar = true;
        $this->errorAccion = null;
    }

    /** @return array<int, string> */
    private function valoresFrecuentes(string $campo, int $limite = 25): array
    {
        $consulta = Ticket::query();
        $usuario = Auth::user();
        if ($usuario) {
            $consulta->porRol($usuario);
        }

        return $consulta
            ->select($campo, DB::raw('count(*) as total'))
            ->whereNotNull($campo)
            ->where($campo, '!=', '')
            ->groupBy($campo)
            ->orderByDesc('total')
            ->limit($limite)
            ->pluck($campo)
            ->map(fn ($valor) => (string) $valor)
            ->values()
            ->all();
    }

    /** Guarda los cambios y registra el historial. */
    public function guardarEdicion(): void
    {
        Gate::authorize('update', $this->ticket());

        $t = $this->ticket();

        $this->validate([
            'edit_texto_breve' => ['required', 'string', 'max:255'],
            'edit_prioridad' => ['required', 'string'],
            'edit_clase_orden' => ['required', 'in:FSMA,FSMC'],
            'edit_fecha_entrada' => ['required', 'date'],
            'edit_fin_extrema' => ['nullable', 'date', 'after_or_equal:edit_fecha_entrada'],
            'edit_provincia_codigo' => ['required', Rule::in(array_merge(array_keys(self::PROVINCIAS), [$t->provincia_codigo]))],
        ]);

        // Solo se editan estos campos: estado/estatus (Excel), lo_resolvio,
        // fecha_resolucion y sitio_id no se tocan al guardar la edicion.
        $antes = [
            'texto_breve' => $t->texto_breve,
            'descripcion' => $t->descripcion,
            'ubicacion' => $t->ubicacion,
            'calle' => $t->calle,
            'prioridad' => $t->prioridad,
            'comentarios' => $t->comentarios,
            'clase_orden' => $t->clase_orden,
            'tipo' => $t->tipo,
            'fecha_entrada' => $t->fecha_entrada?->toDateString(),
            'fin_extrema' => $t->fin_extrema?->toDateString(),
            'provincia_codigo' => $t->provincia_codigo,
            'provincia_nombre' => $t->provincia_nombre,
        ];

        $t->fill([
            'texto_breve' => $this->edit_texto_breve,
            'descripcion' => $this->edit_descripcion !== '' ? $this->edit_descripcion : null,
            'ubicacion' => $this->edit_ubicacion !== '' ? $this->edit_ubicacion : null,
            'calle' => $this->edit_calle !== '' ? $this->edit_calle : null,
            'prioridad' => $this->edit_prioridad,
            'comentarios' => $this->edit_comentarios !== '' ? $this->edit_comentarios : null,
            'clase_orden' => $this->edit_clase_orden,
            'tipo' => $this->edit_clase_orden === 'FSMC' ? 'preventivo' : 'correctivo',
            'fecha_entrada' => $this->edit_fecha_entrada,
            'fin_extrema' => $this->edit_fin_extrema !== '' ? $this->edit_fin_extrema : null,
            'provincia_codigo' => $this->edit_provincia_codigo,
            'provincia_nombre' => self::PROVINCIAS[$this->edit_provincia_codigo] ?? $t->provincia_nombre,
        ]);

        $t->save(); // el evento saving recalcula el SLA

        TicketHistorial::create([
            'ticket_id' => $t->id,
            'user_id' => Auth::id(),
            'accion' => 'editado',
            'detalles' => ['antes' => $antes, 'despues' => $t->only(array_keys($antes))],
        ]);

        $this->mostrarEditar = false;
        $this->exito = '✏️ Datos del ticket actualizados.';
    }

    // ======================================================================
    //  WORKFLOW
    // ======================================================================

    public function resolver(): void
    {
        $this->errorAccion = null;
        Gate::authorize('resolve', $this->ticket());

        try {
            $this->flujo()->resolver(
                $this->ticket(),
                Auth::user(),
                $this->comentarioResolucion !== '' ? $this->comentarioResolucion : null
            );

            $this->exito = '✅ Ticket resuelto.'
                .($this->ticket()->drive_folder_url ? ' Carpeta de Drive creada.' : '');
            $this->mostrarResolver = false;
            $this->comentarioResolucion = '';
        } catch (\Throwable $e) {
            $this->errorAccion = $e->getMessage();
        }
    }

    public function cerrar(): void
    {
        $this->errorAccion = null;
        Gate::authorize('close', $this->ticket());

        try {
            $this->flujo()->cerrar(
                $this->ticket(),
                Auth::user(),
                $this->comentarioCierre !== '' ? $this->comentarioCierre : null
            );

            $this->exito = '🔒 Ticket cerrado.';
            $this->mostrarCerrar = false;
            $this->comentarioCierre = '';
        } catch (\Throwable $e) {
            $this->errorAccion = $e->getMessage();
        }
    }

    public function reabrir(): void
    {
        $this->errorAccion = null;
        Gate::authorize('reopen', $this->ticket());

        try {
            $this->flujo()->reabrir(
                $this->ticket(),
                Auth::user(),
                $this->convertirACorrectivo,
                $this->motivoReapertura !== '' ? $this->motivoReapertura : null
            );

            $this->exito = '🔄 Ticket reabierto'
                .($this->convertirACorrectivo ? ' y convertido a correctivo.' : '.');
            $this->mostrarReabrir = false;
            $this->motivoReapertura = '';
            $this->convertirACorrectivo = false;
        } catch (\Throwable $e) {
            $this->errorAccion = $e->getMessage();
        }
    }

    /**
     * Registra una auditoria de trabajo (inmutable). El autor siempre es el
     * usuario autenticado. No modifica el ticket en ningun campo. Si el
     * resultado no es CONFORME y se pidio notificar, avisa solo a los
     * supervisores de la zona del sitio (si hay); sin destinatario valido
     * no se inventa ninguno y la auditoria queda registrada igual.
     */
    /** Supervisor de la zona: marca la documentacion fotografica COMPLETA/PENDIENTE. */
    public function marcarDocumentacion(string $estado): void
    {
        $this->errorAccion = null;
        Gate::authorize('markDocumentation', $this->ticket());

        try {
            $this->flujo()->marcarDocumentacion($this->ticket(), Auth::user(), $estado);
            $this->exito = $estado === Ticket::DOC_COMPLETA
                ? '📷 Documentación marcada como COMPLETA.'
                : '📷 Documentación devuelta a PENDIENTE.';
        } catch (\Throwable $e) {
            $this->errorAccion = $e->getMessage();
        }
    }

    public function registrarAuditoria(): void
    {
        $this->errorAccion = null;
        $ticket = $this->ticket();
        Gate::authorize('createAuditoria', $ticket);

        $this->validate([
            'auditoriaResultado' => ['required', Rule::in(AuditoriaTrabajo::RESULTADOS)],
            'auditoriaObservaciones' => [
                Rule::requiredIf(fn () => $this->auditoriaResultado !== AuditoriaTrabajo::RESULTADO_CONFORME),
                'nullable', 'string', 'max:2000',
            ],
            'auditoriaNotificar' => ['boolean'],
        ]);

        $auditoria = AuditoriaTrabajo::create([
            'ticket_id' => $ticket->id,
            'auditor_id' => Auth::id(),
            'resultado' => $this->auditoriaResultado,
            'observaciones' => trim($this->auditoriaObservaciones) !== '' ? trim($this->auditoriaObservaciones) : null,
        ]);

        $mensaje = '🔎 Auditoría registrada: '.$auditoria->resultadoLabel().'.';

        if ($this->auditoriaNotificar && ! $auditoria->esConforme()) {
            $destinatarios = $ticket->sitio?->zona_id
                ? User::where('role', User::ROLE_SUPERVISOR)
                    ->where('activo', true)
                    ->whereHas('zonasAsignadas', fn ($q) => $q->where('zona_id', $ticket->sitio->zona_id))
                    ->get()
                : collect();

            if ($destinatarios->isNotEmpty()) {
                Notification::send($destinatarios, new ObservacionTicketAuditoria($auditoria));
                $mensaje .= ' Notificación enviada al supervisor de la zona.';
            } else {
                $mensaje .= ' (Sin supervisor de zona para notificar.)';
            }
        }

        $this->exito = $mensaje;
        $this->mostrarAuditoria = false;
        $this->auditoriaResultado = AuditoriaTrabajo::RESULTADO_CONFORME;
        $this->auditoriaObservaciones = '';
        $this->auditoriaNotificar = true;
    }

    public function guardarAsignacion(): void
    {
        $this->errorAccion = null;
        Gate::authorize('assign', $this->ticket());

        $usuario = Auth::user();

        // un supervisor solo puede asignar a sus propios tecnicos
        if ($usuario->isSupervisor()) {
            $tecnicosValidos = $usuario->tecnicoIds();
            $invalidos = array_diff($this->tecnicosSeleccionados, $tecnicosValidos);
            if (! empty($invalidos)) {
                $this->errorAccion = 'Solo podés asignar técnicos que estén bajo tu supervisión.';
                return;
            }
        }

        try {
            $this->flujo()->asignar($this->ticket(), $this->tecnicosSeleccionados, $usuario);
            $this->exito = '👷 Técnicos asignados.';
            $this->mostrarAsignar = false;
        } catch (\Throwable $e) {
            $this->errorAccion = $e->getMessage();
        }
    }

    // ======================================================================
    //  COMENTARIOS / FOTOS
    // ======================================================================

    public function agregarComentario(): void
    {
        Gate::authorize('comment', $this->ticket());

        $texto = trim($this->nuevoComentario);
        if ($texto === '') {
            return;
        }

        TicketComentario::create([
            'ticket_id' => $this->ticketId,
            'user_id' => Auth::id(),
            'tipo' => 'general',
            'texto' => $texto,
        ]);

        $this->nuevoComentario = '';
        $this->exito = '💬 Comentario agregado.';
    }

    /** Quita un archivo de la seleccion pendiente (sin tocar BD ni archivos permanentes). */
    public function quitarPendiente(string $origen, int $indice): void
    {
        if ($origen === 'camara') {
            $this->fotoCamara = null;

            return;
        }

        if (isset($this->fotos[$indice])) {
            unset($this->fotos[$indice]);
            $this->fotos = array_values($this->fotos);
        }
    }

    /**
     * Reglas de la subida temporal de Livewire: sin esto, un archivo que supera
     * el maximo cae en el mensaje generico en ingles ("failed to upload").
     * El formato se valida despues foto por foto en subirFotos (con mensaje propio).
     */
    protected function rules(): array
    {
        return [
            'fotos' => ['nullable', 'array'],
            'fotos.*' => ['file', 'max:10240'],
            'fotoCamara' => ['nullable', 'file', 'max:10240'],
        ];
    }

    /** @return array<string, string> */
    protected function validationMessages(): array
    {
        return $this->messages();
    }

    /** Mensajes de validacion de Livewire (su ciclo de subida usa messages()). */
    protected function messages(): array
    {
        return [
            'fotos.*.max' => 'Cada fotografía puede pesar hasta 10 MB.',
            'fotoCamara.max' => 'Cada fotografía puede pesar hasta 10 MB.',
            'fotos.*.file' => 'El archivo no es una imagen válida.',
            'fotoCamara.file' => 'El archivo no es una imagen válida.',
        ];
    }

    /**
     * Sube el lote seleccionado (galeria multiple + camara). Cada foto se
     * procesa en su propia transaccion: un fallo individual no cancela las
     * demas y los archivos de los fallos quedan en la seleccion para reintentar.
     * Limites por operacion: 10 archivos, 10 MB por archivo, 60 MB el lote,
     * 25 megapixeles por imagen (rechazado antes de decodificar).
     */
    public function subirFotos(?float $lat = null, ?float $lng = null): void
    {
        $this->errorAccion = null;
        $this->resultadoLote = [];

        $ticket = $this->ticket();
        Gate::authorize('uploadPhoto', $ticket);

        $candidatas = [];
        foreach ($this->fotos as $i => $archivo) {
            $candidatas[] = ['origen' => 'galeria', 'indice' => $i, 'archivo' => $archivo];
        }
        if ($this->fotoCamara) {
            $candidatas[] = ['origen' => 'camara', 'indice' => 0, 'archivo' => $this->fotoCamara];
        }

        if ($candidatas === []) {
            $this->errorAccion = 'Elegí al menos una fotografía.';

            return;
        }

        if (count($candidatas) > 10) {
            $this->errorAccion = 'El lote supera el máximo de 10 fotografías por operación.';

            return;
        }

        $totalBytes = array_sum(array_map(fn ($c) => $c['archivo']->getSize(), $candidatas));
        if ($totalBytes > 60 * 1024 * 1024) {
            $this->errorAccion = 'El lote supera el máximo de 60 MB por operación.';

            return;
        }

        $completadas = 0;
        $duplicadas = 0;
        $errores = 0;
        $indicesOk = ['galeria' => [], 'camara' => false];

        foreach ($candidatas as $cand) {
            $archivo = $cand['archivo'];
            $nombre = $archivo->getClientOriginalName();

            $validador = \Illuminate\Support\Facades\Validator::make(
                ['foto' => $archivo],
                ['foto' => ['required', 'image', 'max:10240']],
                ['foto.max' => 'Cada fotografía puede pesar hasta 10 MB.', 'foto.image' => 'El archivo no es una imagen válida.']
            );

            if ($validador->fails()) {
                $errores++;
                $this->resultadoLote[] = ['nombre' => $nombre, 'estado' => 'error', 'mensaje' => $validador->errors()->first('foto')];

                continue;
            }

            try {
                $resultado = $this->procesarFoto($ticket, $archivo, $lat, $lng);

                if ($resultado['estado'] === 'duplicada') {
                    $duplicadas++;
                } else {
                    $completadas++;
                }
                $this->resultadoLote[] = [
                    'nombre' => $nombre,
                    'estado' => $resultado['estado'],
                    'mensaje' => $resultado['estado'] === 'duplicada' ? 'Ya estaba registrada (sin duplicar).' : 'Subida.',
                ];
                $indicesOk[$cand['origen']][$cand['indice']] = true;
            } catch (\Throwable $e) {
                $errores++;
                $this->resultadoLote[] = ['nombre' => $nombre, 'estado' => 'error', 'mensaje' => $e->getMessage()];
            }
        }

        // Solo se retiran de la seleccion los archivos confirmados/duplicados;
        // los fallidos quedan para reintentar.
        $this->fotos = array_values(array_filter(
            $this->fotos,
            fn ($i) => empty($indicesOk['galeria'][$i]),
            ARRAY_FILTER_USE_KEY
        ));
        if (! empty($indicesOk['camara'])) {
            $this->fotoCamara = null;
        }

        if ($completadas + $duplicadas > 0) {
            $this->exito = sprintf('📷 %d foto(s) subida(s)%s.', $completadas, $duplicadas ? " y {$duplicadas} ya registrada(s)" : '');
        }
        if ($errores > 0) {
            $this->errorAccion = $completadas + $duplicadas > 0
                ? 'Algunas fotografías no pudieron subirse; quedan seleccionadas para reintentar.'
                : 'No se pudo subir ninguna fotografía. Revisá los errores e intentá de nuevo.';
        }
    }

    /**
     * Procesa UNA fotografia: guarda el original intacto en el disco
     * privado, genera derivado y miniatura, y persiste fila+historial
     * en transaccion. Si algo falla, borra los archivos creados.
     *
     * @return array{estado: string, foto: TicketFoto}
     */
    private function procesarFoto(Ticket $ticket, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile $archivo, ?float $lat, ?float $lng): array
    {
        $rutaReal = $archivo->getRealPath();
        $info = @getimagesize($rutaReal);
        if ($info === false) {
            throw new \RuntimeException('La imagen está corrupta o no es válida.');
        }

        [$ancho, $alto] = [(int) $info[0], (int) $info[1]];
        if ($ancho * $alto > 25_000_000) {
            throw new \RuntimeException('La imagen supera los 25 megapíxeles permitidos.');
        }

        $mime = $info['mime'] ?? $archivo->getMimeType();
        $hash = hash_file('sha256', $rutaReal);

        $existente = TicketFoto::query()
            ->where('ticket_id', $ticket->id)
            ->where('user_id', Auth::id())
            ->where('hash_sha256', $hash)
            ->whereNull('deleted_at')
            ->first();

        if ($existente) {
            return ['estado' => 'duplicada', 'foto' => $existente];
        }

        $uuid = (string) Str::uuid();
        $extensiones = [
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif',
            'image/webp' => 'webp', 'image/bmp' => 'bmp',
        ];
        $ext = $extensiones[$mime] ?? ($archivo->getClientOriginalExtension() ?: 'bin');
        $base = "fotos-tickets/{$ticket->id}";
        $rutaOriginal = "{$base}/originales/{$uuid}.{$ext}";
        $rutaDerivada = "{$base}/derivados/{$uuid}.jpg";
        $rutaMiniatura = "{$base}/miniaturas/{$uuid}.jpg";

        $creados = [];

        try {
            Storage::disk('local')->put($rutaOriginal, (string) file_get_contents($rutaReal));
            $creados[] = $rutaOriginal;

            [$derivadoBytes, $miniaturaBytes] = $this->generarDerivados($rutaReal, $mime);
            $rutaFinalDerivada = $rutaDerivada;
            $rutaFinalMiniatura = $rutaMiniatura;

            if ($derivadoBytes !== null) {
                Storage::disk('local')->put($rutaDerivada, $derivadoBytes);
                $creados[] = $rutaDerivada;
            } else {
                $rutaFinalDerivada = $rutaOriginal;
            }

            if ($miniaturaBytes !== null) {
                Storage::disk('local')->put($rutaMiniatura, $miniaturaBytes);
                $creados[] = $rutaMiniatura;
            } else {
                $rutaFinalMiniatura = $rutaFinalDerivada;
            }

            $foto = DB::transaction(function () use ($ticket, $archivo, $lat, $lng, $rutaFinalDerivada, $rutaOriginal, $rutaFinalMiniatura, $hash, $mime, $ancho, $alto) {
                $foto = TicketFoto::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => Auth::id(),
                    'tipo' => 'foto',
                    'ruta' => $rutaFinalDerivada,
                    'ruta_original' => $rutaOriginal,
                    'ruta_miniatura' => $rutaFinalMiniatura,
                    'hash_sha256' => $hash,
                    'mime' => $mime,
                    'tamano_bytes' => $archivo->getSize(),
                    'ancho' => $ancho,
                    'alto' => $alto,
                    'nombre_original' => $archivo->getClientOriginalName(),
                    'drive_estado' => 'pendiente',
                    'lat' => $lat,
                    'lng' => $lng,
                    'direccion' => '',
                    'tomada_at' => now(),
                ]);

                TicketHistorial::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => Auth::id(),
                    'accion' => 'foto',
                    'detalles' => ['tipo' => 'foto', 'foto_id' => $foto->id, 'hash_sha256' => $hash, 'drive' => 'pendiente'],
                ]);

                return $foto;
            });
        } catch (\Throwable $e) {
            foreach ($creados as $ruta) {
                Storage::disk('local')->delete($ruta);
            }

            throw $e;
        }

        // Drive recien al aprobar la documentacion: si el ticket YA esta
        // COMPLETA al subir, se sincroniza en el acto con el token resuelto
        // (dueno de la carpeta / admin con Google conectado). Si no, la foto
        // queda pendiente local y no se toca Drive (ni hace falta cuenta).
        try {
            if ($ticket->esDocumentacionCompleta()) {
                $tokenUser = app(GoogleDriveService::class)->usuarioTokenEfectivo(null);
                if ($tokenUser) {
                    SincronizarFotoDrive::dispatch($foto->id, $tokenUser->id)->afterCommit();
                } else {
                    Log::warning('DetalleTicket: foto subida con documentación COMPLETA pero sin token de Drive válido; queda pendiente local.', [
                        'foto_id' => $foto->id,
                        'ticket_id' => $ticket->id,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return ['estado' => 'completada', 'foto' => $foto];
    }

    /**
     * Genera derivado (1920px) y miniatura (480px) en JPEG sobre fondo
     * blanco desde la imagen ya acotada en megapixeles. Devuelve nulls si
     * el formato no es procesable por GD (se reutiliza el original).
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function generarDerivados(string $rutaReal, string $mime): array
    {
        $origen = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($rutaReal),
            'image/png' => @imagecreatefrompng($rutaReal),
            'image/gif' => @imagecreatefromgif($rutaReal),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($rutaReal) : false,
            'image/bmp' => function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($rutaReal) : false,
            default => false,
        };

        if ($origen === false) {
            return [null, null];
        }

        $origen = $this->orientarSegunExif($origen, $rutaReal, $mime);
        $derivado = $this->redimensionarJpeg($origen, 1920);
        $miniatura = $this->redimensionarJpeg($origen, 480);
        imagedestroy($origen);

        return [$derivado, $miniatura];
    }

    private function redimensionarJpeg($origen, int $maximo): ?string
    {
        $ancho = imagesx($origen);
        $alto = imagesy($origen);
        $escala = min(1.0, $maximo / max($ancho, $alto));
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));

        $destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        $blanco = imagecolorallocate($destino, 255, 255, 255);
        imagefilledrectangle($destino, 0, 0, $nuevoAncho, $nuevoAlto, $blanco);
        imagecopyresampled($destino, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        ob_start();
        imagejpeg($destino, null, 88);
        $bytes = ob_get_clean();
        imagedestroy($destino);

        return $bytes === false ? null : $bytes;
    }

    private function orientarSegunExif($imagen, string $rutaReal, string $mime)
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $imagen;
        }

        $exif = @exif_read_data($rutaReal);
        $orientacion = $exif['Orientation'] ?? 1;

        return match ((int) $orientacion) {
            2 => $this->voltear($imagen, IMG_FLIP_HORIZONTAL),
            3 => imagerotate($imagen, 180, 0) ?: $imagen,
            4 => $this->voltear($imagen, IMG_FLIP_VERTICAL),
            5 => $this->voltear(imagerotate($imagen, 90, 0) ?: $imagen, IMG_FLIP_HORIZONTAL),
            6 => imagerotate($imagen, -90, 0) ?: $imagen,
            7 => $this->voltear(imagerotate($imagen, 90, 0) ?: $imagen, IMG_FLIP_VERTICAL),
            8 => imagerotate($imagen, 90, 0) ?: $imagen,
            default => $imagen,
        };
    }

    private function voltear($imagen, int $modo)
    {
        $copia = $imagen;
        imageflip($copia, $modo);

        return $copia;
    }

    /**
     * Elimina (logicamente) una fotografia propia. La fila y su historial
     * se conservan; los archivos se borran luego de confirmado en BD y un
     * fallo de limpieza queda marcado para reintento (fotos:limpiar-eliminadas).
     */
    public function eliminarFoto(int $fotoId): void
    {
        $this->errorAccion = null;
        $ticket = $this->ticket();

        $foto = TicketFoto::query()
            ->where('ticket_id', $ticket->id)
            ->findOrFail($fotoId);

        Gate::authorize('deletePhoto', $foto);

        try {
            if ($foto->deleted_at === null) {
                DB::transaction(function () use ($foto) {
                    $foto->forceFill([
                        'deleted_at' => now(),
                        'deleted_by' => Auth::id(),
                        'drive_estado' => $foto->drive_url ? 'eliminacion_pendiente' : $foto->drive_estado,
                    ])->save();

                    TicketHistorial::create([
                        'ticket_id' => $foto->ticket_id,
                        'user_id' => Auth::id(),
                        'accion' => 'foto_eliminada',
                        'detalles' => [
                            'foto_id' => $foto->id,
                            'nombre_original' => $foto->nombre_original ?: basename((string) $foto->ruta),
                            'hash_sha256' => $foto->hash_sha256,
                            'drive_url' => $foto->drive_url,
                        ],
                    ]);
                });
            }

            $limpiezaOk = $this->borrarArchivosFoto($foto);

            $foto->forceFill(['limpieza_pendiente' => ! $limpiezaOk])->save();

            $this->exito = $limpiezaOk
                ? '🗑 Foto eliminada.'
                : 'Foto marcada como eliminada; queda limpieza de archivos pendiente.';
        } catch (\Throwable $e) {
            $this->errorAccion = $e->getMessage();
        }
    }

    private function borrarArchivosFoto(TicketFoto $foto): bool
    {
        $rutas = array_values(array_filter(array_unique([
            $foto->ruta_original,
            $foto->ruta,
            $foto->ruta_miniatura,
        ])));

        $ok = true;
        foreach ($rutas as $ruta) {
            foreach (['local', 'public'] as $disco) {
                if (Storage::disk($disco)->exists($ruta)) {
                    $ok = Storage::disk($disco)->delete($ruta) && $ok;
                }
            }
        }

        return $ok;
    }

    // ======================================================================
    //  INSUMOS / CONSUMIBLES
    // ======================================================================

    public function registrarConsumible(): void
    {
        $this->errorAccion = null;

        Gate::authorize('registerConsumible', $this->ticket());

        $this->validate([
            'articuloId' => ['required', 'exists:articulos_inventario,id'],
            'cantidad' => ['required', 'integer', 'min:1'],
        ], [
            'articuloId.required' => 'Elegí un insumo antes de registrar.',
            'articuloId.exists' => 'El insumo seleccionado ya no existe.',
            'cantidad.min' => 'La cantidad debe ser al menos 1.',
        ]);

        $articulo = ArticuloInventario::findOrFail($this->articuloId);

        if ($this->cantidad > $articulo->stock_actual) {
            $this->addError('cantidad', "Stock insuficiente. Hay {$articulo->stock_actual} unidades disponibles.");
            return;
        }

        ConsumibleTicket::create([
            'ticket_id' => $this->ticketId,
            'articulo_id' => $articulo->id,
            'cantidad_utilizada' => $this->cantidad,
            'precio_unitario_momento' => $articulo->precio_unitario,
            'registrado_por' => Auth::id(),
            'consumido_at' => now(),
        ]);

        $articulo->decrement('stock_actual', $this->cantidad);

        $this->articuloId = null;
        $this->cantidad = 1;
        $this->exito = '🧾 Insumo registrado y stock actualizado.';
    }

    // ======================================================================
    //  RENDER
    // ======================================================================

    public function render()
    {
        $ticket = $this->ticket();
        Gate::authorize('view', $ticket);
        $usuario = Auth::user();

        if ($usuario->isSupervisor()) {
            $tecnicosDisponibles = $usuario->tecnicos()->get();
        } elseif ($usuario->isAdmin()) {
            $tecnicosDisponibles = User::where('role', User::ROLE_TECNICO)
                ->activas()
                ->orderBy('area')
                ->orderBy('name')
                ->get();
        } else {
            $tecnicosDisponibles = collect();
        }

        $articulos = ArticuloInventario::where('activo', true)->orderBy('nombre_articulo')->get();

        return view('livewire.detalle-ticket', [
            'ticket' => $ticket,
            'usuario' => $usuario,
            'tecnicosDisponibles' => $tecnicosDisponibles,
            'articulos' => $articulos,
            'consumibles' => $ticket->consumibles()->with('articulo')->latest('consumido_at')->get(),
            'puedeAsignar' => $usuario->puedeGestionar(),
            'puedeResolver' => $usuario->puedeGestionar() && $ticket->puedeResolverse(),
            'puedeCerrar' => $usuario->isAdmin() && $ticket->puedeCerrarse(),
            'puedeReabrir' => \Illuminate\Support\Facades\Gate::allows('reopen', $ticket) && $ticket->puedeReabrirse(),
            'auditoriasTrabajos' => Gate::allows('viewAuditorias', $ticket)
                ? $ticket->auditorias()->with('auditor')->get()
                : collect(),
            'puedeAuditar' => Gate::allows('createAuditoria', $ticket),
            'puedeMarcarDocumentacion' => Gate::allows('markDocumentation', $ticket),
        ]);
    }

    // ======================================================================
    //  INTERNOS
    // ======================================================================

    private function ticket(): Ticket
    {
        return Ticket::with(['sitio', 'tecnicos', 'comentariosSistema.user', 'fotos.user', 'historial.user', 'auditorias.auditor'])
            ->findOrFail($this->ticketId);
    }

    private function flujo(): FlujoTicketService
    {
        return app(FlujoTicketService::class);
    }
}
