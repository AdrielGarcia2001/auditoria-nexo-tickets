<div class="space-y-4">
    {{-- CABECERA --}}
    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('tickets.index') }}" class="text-sm text-slate-400 hover:text-slate-600">← Volver al listado</a>
                <h1 class="mt-1 font-mono text-xl font-bold text-slate-900">
                    #{{ $ticket->numero_orden }}
                    @if ($ticket->reabierto)
                        <span class="ml-1 rounded bg-purple-100 px-2 py-0.5 text-xs font-sans text-purple-700">REABIERTO</span>
                    @endif
                </h1>
                <p class="text-sm text-slate-600">{{ $ticket->texto_breve }}</p>
                <p class="text-xs text-slate-400">{{ $ticket->ubicacion }} · {{ $ticket->calle }} · {{ $ticket->provincia_nombre }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                @include('partials.badge-estado', ['estado' => $ticket->estado_workflow])
                <span class="rounded-full px-2 py-0.5 font-semibold ring-1 {{ $ticket->tipo === 'preventivo' ? 'bg-blue-100 text-blue-700 ring-blue-200' : 'bg-orange-100 text-orange-700 ring-orange-200' }}">{{ $ticket->tipo }}</span>
                @include('partials.badge-prioridad', ['prioridad' => $ticket->prioridad])
                @if ($ticket->sla_vencimiento)
                    <span class="rounded-full px-2 py-0.5 font-semibold ring-1
                        {{ $ticket->slaVencido() ? 'bg-red-100 text-red-700 ring-red-200' : ($ticket->slaPorVencer() ? 'bg-amber-100 text-amber-700 ring-amber-200' : 'bg-slate-100 text-slate-600 ring-slate-200') }}">
                        SLA {{ $ticket->slaVencido() ? 'vencido' : $ticket->sla_vencimiento->format('d/m/Y H:i') }}
                    </span>
                @else
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 font-semibold text-slate-500 ring-1 ring-slate-200">SIN SLA</span>
                @endif
            </div>
        </div>

        @if ($exito)
            <div class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700 ring-1 ring-emerald-200">{{ $exito }}</div>
        @endif
        @if ($errorAccion)
            <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 ring-1 ring-red-200">{{ $errorAccion }}</div>
        @endif

        <div class="mt-4 flex flex-wrap gap-2">
            @if ($puedeResolver)
                <button wire:click="$toggle('mostrarResolver')" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">✅ Resolver ticket</button>
            @endif
            @if ($puedeCerrar)
                <button wire:click="$toggle('mostrarCerrar')" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">🔒 Cerrar ticket</button>
                <button wire:click="$toggle('mostrarReabrir')" class="rounded-lg bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700">🔄 Reabrir</button>
            @endif
            @if ($puedeAsignar)
                <button wire:click="$toggle('mostrarAsignar')" class="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">
                    👷 {{ $ticket->tecnicos->isEmpty() ? 'Asignar técnicos' : 'Reasignar' }}
                </button>
            @endif

            @if ($usuario->puedeGestionar())
                <button wire:click="abrirEditar" class="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">
                    ✏️ Editar datos
                </button>
            @endif
            @if ($ticket->drive_folder_url)
                <a href="{{ $ticket->drive_folder_url }}" target="_blank" rel="noopener" class="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-blue-700 ring-1 ring-blue-300 hover:bg-blue-50">📂 Carpeta en Drive</a>
            @endif
        </div>

        {{-- formularios de accion --}}
        @if ($mostrarResolver)
            <div class="mt-3 rounded-lg bg-emerald-50 p-4 ring-1 ring-emerald-200">
                <label class="block text-sm font-medium text-emerald-900">Comentario de resolución (opcional, se guarda en Drive)</label>
                <textarea wire:model="comentarioResolucion" rows="2" class="mt-1 w-full rounded-lg border border-emerald-300 px-3 py-2 text-sm"></textarea>
                <div class="mt-2 flex gap-2">
                    <button wire:click="resolver" wire:loading.attr="disabled" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Confirmar resolución</button>
                    <button wire:click="$toggle('mostrarResolver')" class="rounded-lg px-4 py-2 text-sm text-slate-600">Cancelar</button>
                </div>
            </div>
        @endif

        @if ($mostrarCerrar)
            <div class="mt-3 rounded-lg bg-slate-50 p-4 ring-1 ring-slate-200">
                <label class="mb-1 block text-sm font-medium text-slate-700">Comentario de cierre (opcional)</label>
                <textarea wire:model="comentarioCierre" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                <div class="mt-2 flex gap-2">
                    <button wire:click="cerrar" wire:loading.attr="disabled" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Confirmar cierre</button>
                    <button wire:click="$toggle('mostrarCerrar')" class="rounded-lg px-4 py-2 text-sm text-slate-600">Cancelar</button>
                </div>
            </div>
        @endif

        @if ($mostrarReabrir)
            <div class="mt-3 rounded-lg bg-purple-50 p-4 ring-1 ring-purple-200">
                <label class="flex items-center gap-2 text-sm font-medium text-purple-900">
                    <input type="checkbox" wire:model="convertirACorrectivo" class="rounded border-purple-300"> Cambiar de preventivo a correctivo al reabrir
                </label>
                <label class="mt-2 block text-sm font-medium text-purple-900">Motivo de reapertura (opcional)</label>
                <textarea wire:model="motivoReapertura" rows="2" class="mt-1 w-full rounded-lg border border-purple-300 px-3 py-2 text-sm"></textarea>
                <div class="mt-2 flex gap-2">
                    <button wire:click="reabrir" wire:loading.attr="disabled" class="rounded-lg bg-purple-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Confirmar reapertura</button>
                    <button wire:click="$toggle('mostrarReabrir')" class="rounded-lg px-4 py-2 text-sm text-slate-600">Cancelar</button>
                </div>
            </div>
        @endif

        @if ($mostrarAsignar)
            <div class="mt-3 rounded-lg bg-blue-50 p-4 ring-1 ring-blue-200">
                <p class="text-sm font-medium text-blue-900">Elegí los técnicos (máx. {{ $ticket->limiteTecnicos() }} para {{ $ticket->area() }}):</p>
                <div class="mt-2 grid grid-cols-1 gap-1 sm:grid-cols-2">
                    @forelse ($tecnicosDisponibles as $tecnico)
                        <label class="flex items-center gap-2 rounded-md bg-white px-2 py-1.5 text-sm ring-1 ring-blue-100">
                            <input type="checkbox" wire:model.live="tecnicosSeleccionados" value="{{ $tecnico->id }}" class="rounded border-blue-300">
                            {{ $tecnico->name }} <span class="text-xs text-slate-400">({{ $tecnico->area ?? 'sin área' }})</span>
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">No hay técnicos disponibles para asignar.</p>
                    @endforelse
                </div>
                <div class="mt-3 flex gap-2">
                    <button wire:click="guardarAsignacion" wire:loading.attr="disabled" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Guardar asignación</button>
                    <button wire:click="$toggle('mostrarAsignar')" class="rounded-lg px-4 py-2 text-sm text-slate-600">Cancelar</button>
                </div>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- COLUMNA IZQUIERDA: DATOS DEL EXCEL --}}
        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="font-semibold text-slate-900">📄 Datos del Excel</h2>
                <dl class="mt-3 grid grid-cols-1 gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                    @php
                        $campos = [
                            'MDA' => $ticket->mda,
                            'N° ORDEN' => $ticket->numero_orden,
                            'CLASE ORDEN' => $ticket->clase_orden,
                            'FECHA ENTRADA' => $ticket->fecha_entrada?->format('d/m/Y'),
                            'GRUPO PLANIFICADOR' => $ticket->grupo_planificador,
                            'TEXTO BREVE' => $ticket->texto_breve,
                            'CALLE' => $ticket->calle,
                            'UBICACION' => $ticket->ubicacion,
                            'PROVINCIA' => $ticket->provincia_codigo.' · '.$ticket->provincia_nombre,
                            'INICIO EXTREMA' => $ticket->inicio_extrema?->format('d/m/Y'),
                            'FIN EXTREMA' => $ticket->fin_extrema?->format('d/m/Y'),
                            'ESTATUS' => $ticket->estatus,
                            'PRIORIDAD' => $ticket->prioridad,
                            'ESTADO (Excel)' => $ticket->estado,
                            'LO RESOLVIÓ' => $ticket->lo_resolvio,
                            'FECHA DE RESOLUCIÓN' => $ticket->fecha_resolucion?->format('d/m/Y'),
                            'AÑO' => $ticket->anio,
                            'ÁREA DE EMPRESA' => $ticket->area_empresa,
                            'HOJA / FILA' => ($ticket->origen_hoja ? $ticket->origen_hoja.' · fila '.$ticket->fila_origen : null),
                            'RESOLUCIÓN' => $ticket->comentarios,
                        ];
                    @endphp
                    @foreach ($campos as $etiqueta => $valor)
                        <div class="flex gap-2 border-b border-slate-50 py-1">
                            <dt class="w-44 shrink-0 text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $etiqueta }}</dt>
                            <dd class="min-w-0 flex-1 break-words text-slate-700">{{ $valor ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            @if ($ticket->descripcion)
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h2 class="font-semibold text-slate-900">📝 Descripción</h2>
                    <p class="mt-2 max-h-64 overflow-auto whitespace-pre-line text-sm text-slate-600">{{ $ticket->descripcion }}</p>
                </div>
            @endif


        </div>

        {{-- COLUMNA DERECHA --}}
        <div class="space-y-4">
            {{-- tecnicos asignados --}}
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="font-semibold text-slate-900">👷 Técnicos</h2>
                @if ($ticket->tecnicos->isEmpty())
                    <p class="mt-2 text-sm text-slate-400">Sin asignar.</p>
                @else
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach ($ticket->tecnicos as $tecnico)
                            <li class="flex items-center justify-between rounded-md bg-slate-50 px-2 py-1.5">
                                <span>{{ $tecnico->name }}</span><span class="text-xs text-slate-400">{{ $tecnico->area }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- documentacion fotografica --}}
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="font-semibold text-slate-900">📷 Documentación fotográfica</h2>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    @if ($ticket->esDocumentacionCompleta())
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-200">COMPLETA</span>
                    @else
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-800 ring-1 ring-amber-200">PENDIENTE</span>
                    @endif
                </div>
                @if ($ticket->documentacion_marcada_por)
                    <p class="mt-2 text-xs text-slate-400">Marcada por {{ $ticket->documentacionMarcadaPor?->name }} · {{ $ticket->documentacion_marcada_at?->format('d/m/Y H:i') }}</p>
                @endif
                @if ($puedeMarcarDocumentacion)
                    <div class="mt-3">
                        @if ($ticket->esDocumentacionCompleta())
                            <button wire:click="marcarDocumentacion('pendiente')" wire:loading.attr="disabled" class="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-amber-700 ring-1 ring-amber-300 hover:bg-amber-50">Devolver a PENDIENTE</button>
                        @else
                            <button wire:click="marcarDocumentacion('completa')" wire:loading.attr="disabled" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50">Marcar COMPLETA</button>
                        @endif
                    </div>
                @endif
            </div>

            {{-- fotos (tecnicos y admin): camara PWA + galeria multiple, con seleccion previa --}}
            @if ($usuario->isTecnico() || $usuario->isAdmin())
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h2 class="font-semibold text-slate-900">📷 Fotos</h2>
                    @if ($ticket->fotos->isNotEmpty())
                        <div class="mt-2 grid grid-cols-3 gap-2">
                            @foreach ($ticket->fotos as $foto)
                                <div>
                                    <a href="{{ route('fotos.archivo', [$foto, 'derivado']) }}" target="_blank" rel="noopener" class="group relative block aspect-square overflow-hidden rounded-lg ring-1 ring-slate-200">
                                        <img src="{{ route('fotos.archivo', [$foto, 'miniatura']) }}" alt="Foto" class="h-full w-full object-cover">
                                    </a>
                                    @can('deletePhoto', $foto)
                                        <button type="button" wire:click="eliminarFoto({{ $foto->id }})" wire:confirm="¿Eliminar esta foto? Se guarda el registro de la eliminación."
                                                class="mt-1 w-full rounded-lg bg-white px-2 py-1 text-xs font-semibold text-red-700 ring-1 ring-red-200 hover:bg-red-50">
                                            🗑 Eliminar
                                        </button>
                                    @endcan
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-3 space-y-3 border-t border-slate-100 pt-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">📸 Tomar fotografía</label>
                            <input type="file" wire:model="fotoCamara" accept="image/*" capture="environment"
                                   class="block w-full text-xs text-slate-500 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                            <p class="mt-1 text-[11px] text-slate-400">Abre la cámara trasera si tu navegador lo permite; si no, elegí imágenes desde la galería.</p>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">🖼️ Elegir de galería (varias)</label>
                            <input type="file" wire:model="fotos" multiple accept="image/*"
                                   class="block w-full text-xs text-slate-500 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        </div>
                        @error('fotos') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('fotos.*') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('fotoCamara') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                        @php
                            $seleccionadas = array_merge($fotos, $fotoCamara ? [$fotoCamara] : []);
                            $totalSeleccionado = array_sum(array_map(fn ($f) => $f->getSize(), $seleccionadas));
                        @endphp

                        @if (count($seleccionadas) > 0)
                            <p class="text-xs text-slate-500">{{ count($seleccionadas) }} foto(s) seleccionada(s) · {{ number_format($totalSeleccionado / 1024, 0) }} KB en total (máx. 60 MB por operación)</p>

                            <div class="grid grid-cols-3 gap-2">
                                @foreach ($fotos as $i => $tmp)
                                    <figure class="space-y-1">
                                        <img src="{{ $tmp->temporaryUrl() }}" alt="Foto seleccionada" class="aspect-square w-full rounded-lg object-cover ring-1 ring-slate-200">
                                        <figcaption class="truncate text-[11px] text-slate-500">{{ $tmp->getClientOriginalName() }} ({{ number_format($tmp->getSize() / 1024, 0) }} KB)</figcaption>
                                        <button type="button" wire:click="quitarPendiente('galeria', {{ $i }})" class="w-full rounded-lg bg-white px-2 py-1 text-xs font-semibold text-slate-600 ring-1 ring-slate-300 hover:bg-slate-50">Quitar</button>
                                    </figure>
                                @endforeach
                                @if ($fotoCamara)
                                    <figure class="space-y-1">
                                        <img src="{{ $fotoCamara->temporaryUrl() }}" alt="Foto de cámara" class="aspect-square w-full rounded-lg object-cover ring-1 ring-slate-200">
                                        <figcaption class="truncate text-[11px] text-slate-500">{{ $fotoCamara->getClientOriginalName() }} ({{ number_format($fotoCamara->getSize() / 1024, 0) }} KB)</figcaption>
                                        <button type="button" wire:click="quitarPendiente('camara', 0)" class="w-full rounded-lg bg-white px-2 py-1 text-xs font-semibold text-slate-600 ring-1 ring-slate-300 hover:bg-slate-50">Quitar</button>
                                    </figure>
                                @endif
                            </div>
                        @endif

                        <button type="button" wire:loading.attr="disabled"
                                @click="
                                    if (! navigator.geolocation) { $wire.subirFotos(null, null); return; }
                                    navigator.geolocation.getCurrentPosition(
                                        p => $wire.subirFotos(p.coords.latitude, p.coords.longitude),
                                        () => $wire.subirFotos(null, null),
                                        { enableHighAccuracy: true, timeout: 8000 }
                                    );
                                "
                                class="w-full rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700 disabled:opacity-50">
                            <span wire:loading.remove wire:target="subirFotos">Subir fotos (con GPS)</span>
                            <span wire:loading wire:target="subirFotos">⏳ Subiendo…</span>
                        </button>
                        <p class="text-[11px] text-slate-400">Una sola ubicación GPS por operación; si la denegás, las fotos se suben sin coordenadas. Máx. 10 archivos y 60 MB por operación.</p>

                        @if (!empty($resultadoLote))
                            <ul class="space-y-1 text-xs">
                                @foreach ($resultadoLote as $resultado)
                                    <li class="rounded-lg px-2 py-1.5 ring-1 {{ $resultado['estado'] === 'error' ? 'bg-red-50 text-red-700 ring-red-200' : 'bg-emerald-50 text-emerald-700 ring-emerald-200' }}">
                                        {{ $resultado['nombre'] }} — {{ $resultado['mensaje'] }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @endif

            {{-- fotografias (solo lectura para no tecnicos ni admin: supervisor/auditor) --}}
            @if (! $usuario->isTecnico() && ! $usuario->isAdmin() && $ticket->fotos->isNotEmpty())
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h2 class="font-semibold text-slate-900">📷 Fotos</h2>
                    <div class="mt-2 grid grid-cols-3 gap-2">
                        @foreach ($ticket->fotos as $foto)
                            <a href="{{ $foto->drive_url ?: route('fotos.archivo', [$foto, 'derivado']) }}" target="_blank" rel="noopener" class="group relative block aspect-square overflow-hidden rounded-lg ring-1 ring-slate-200">
                                <img src="{{ route('fotos.archivo', [$foto, 'miniatura']) }}" alt="Foto" class="h-full w-full object-cover">
                            </a>
                            <p class="col-span-3 -mt-1 text-[11px] text-slate-400">{{ $foto->user?->name }} · {{ ($foto->tomada_at ?? $foto->created_at)?->format('d/m/Y H:i') }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- insumos (gestion) --}}
            @if ($usuario->puedeGestionar())
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h2 class="font-semibold text-slate-900">🧾 Insumos consumidos</h2>
                    @if ($consumibles->isNotEmpty())
                        <ul class="mt-2 space-y-1 text-sm">
                            @foreach ($consumibles as $consumible)
                                <li class="flex items-center justify-between rounded-md bg-slate-50 px-2 py-1.5">
                                    <span>{{ $consumible->articulo?->nombre_articulo ?? '—' }} <span class="text-xs text-slate-400">x{{ $consumible->cantidad_utilizada }}</span></span>
                                    <span class="text-xs font-semibold text-slate-600">$ {{ number_format($consumible->gasto, 2, ',', '.') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-2 text-sm text-slate-400">Sin insumos registrados.</p>
                    @endif
                    <div class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                        <select wire:model.live="articuloId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">— elegir insumo —</option>
                            @foreach ($articulos as $articulo)
                                <option value="{{ $articulo->id }}">{{ $articulo->nombre_articulo }} (stock: {{ $articulo->stock_actual }})</option>
                            @endforeach
                        </select>
                        <div class="flex gap-2">
                            <input type="number" wire:model="cantidad" min="1" value="1" class="w-20 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <button wire:click="registrarConsumible" wire:loading.attr="disabled" @disabled(! $articuloId) class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-50">Registrar insumo</button>
                        </div>
                        @error('articuloId') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('cantidad') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endif

            {{-- comentarios del equipo --}}
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="font-semibold text-slate-900">💬 Comentarios del equipo</h2>
                @unless ($usuario->isAuditor())
                    <div class="mt-2 flex gap-2">
                        <input type="text" wire:model="nuevoComentario" wire:keydown.enter="agregarComentario" placeholder="Escribí un comentario…" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button wire:click="agregarComentario" class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700">➤</button>
                    </div>
                @endunless
                <ul class="mt-3 space-y-2">
                    @forelse ($ticket->comentariosSistema as $comentario)
                        <li class="rounded-lg bg-slate-50 p-2.5 text-sm ring-1 ring-slate-100">
                            <div class="flex items-center justify-between text-xs text-slate-400">
                                <span class="font-medium text-slate-600">{{ $comentario->user?->name }}</span>
                                <span>{{ $comentario->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                            <p class="mt-1 whitespace-pre-line text-slate-700">{{ $comentario->texto }}</p>
                        </li>
                    @empty
                        <li class="text-sm text-slate-400">Sin comentarios.</li>
                    @endforelse
                </ul>
            </div>

            {{-- historial --}}
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="font-semibold text-slate-900">🕘 Historial</h2>
                <ul class="mt-2 space-y-2 border-l border-slate-200 pl-3 text-sm">
                    @forelse ($ticket->historial as $evento)
                        <li class="relative">
                            <span class="absolute -left-[1.4rem] top-1.5 h-2 w-2 rounded-full bg-slate-400"></span>
                            <div class="text-slate-700"><strong class="capitalize">{{ $evento->accion }}</strong></div>
                            <div class="text-xs text-slate-400">{{ $evento->user?->name }} · {{ $evento->created_at?->format('d/m/Y H:i') }}</div>
                            @if ($evento->accion === 'resuelto' && !empty($evento->detalles['tecnicos_resolutores']))
                                <div class="text-xs text-slate-500">Resolvieron: {{ collect($evento->detalles['tecnicos_resolutores'])->pluck('nombre')->join(', ') }}</div>
                            @endif
                            @if ($evento->accion === 'foto_eliminada')
                                <div class="text-xs text-slate-500">Foto eliminada: {{ $evento->detalles['nombre_original'] ?? $evento->detalles['foto_id'] ?? '' }}</div>
                            @endif
                        </li>
                    @empty
                        <li class="text-slate-400">Sin eventos.</li>
                    @endforelse
                </ul>
            </div>

            {{-- auditorias de trabajo (inmutables; solo auditor registra) --}}
            @if ($auditoriasTrabajos->isNotEmpty() || $puedeAuditar)
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h2 class="font-semibold text-slate-900">🔎 Auditorías de trabajos</h2>

                    <ul class="mt-3 space-y-2">
                        @forelse ($auditoriasTrabajos as $auditoria)
                            <li class="rounded-lg bg-slate-50 p-2.5 text-sm ring-1 ring-slate-100">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold ring-1 {{ $auditoria->esConforme() ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-amber-100 text-amber-800 ring-amber-200' }}">{{ $auditoria->resultadoLabel() }}</span>
                                    <span class="text-xs text-slate-400">{{ $auditoria->auditor?->name }} · {{ $auditoria->created_at?->format('d/m/Y H:i') }}</span>
                                </div>
                                @if ($auditoria->observaciones)
                                    <p class="mt-1 whitespace-pre-line text-slate-700">{{ $auditoria->observaciones }}</p>
                                @endif
                            </li>
                        @empty
                            <li class="text-sm text-slate-400">Sin auditorías registradas.</li>
                        @endforelse
                    </ul>

                    @if ($puedeAuditar)
                        <div class="mt-3 border-t border-slate-100 pt-3">
                            @unless ($mostrarAuditoria)
                                <button wire:click="$toggle('mostrarAuditoria')" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">🔎 Registrar auditoría</button>
                            @else
                                <div class="space-y-2">
                                    <label class="block text-sm font-medium text-slate-700">Resultado</label>
                                    <select wire:model="auditoriaResultado" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        @foreach (\App\Models\AuditoriaTrabajo::RESULTADOS_LABELS as $valor => $label)
                                            <option value="{{ $valor }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('auditoriaResultado') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                                    <label class="block text-sm font-medium text-slate-700">Observaciones</label>
                                    <textarea wire:model="auditoriaObservaciones" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Qué se verificó y qué se observó (obligatorio salvo Conforme)"></textarea>
                                    @error('auditoriaObservaciones') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                                    <label class="flex items-center gap-2 text-sm text-slate-700">
                                        <input type="checkbox" wire:model="auditoriaNotificar" class="rounded border-slate-300">
                                        Notificar al supervisor de la zona si hay observaciones
                                    </label>

                                    <div class="flex gap-2">
                                        <button wire:click="registrarAuditoria" wire:loading.attr="disabled" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 disabled:opacity-50">Guardar auditoría</button>
                                        <button wire:click="$toggle('mostrarAuditoria')" class="rounded-lg px-4 py-2 text-sm text-slate-600">Cancelar</button>
                                    </div>
                                    <p class="text-[11px] text-slate-400">La auditoría queda registrada y no puede editarse ni eliminarse. No modifica el estado del ticket.</p>
                                </div>
                            @endunless
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- MODAL: editar datos del ticket (admin y supervisor) --}}
    @if ($mostrarEditar)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h2 class="text-lg font-semibold text-slate-900">✏️ Editar datos del ticket</h2>
                    <button wire:click="$set('mostrarEditar', false)" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>

                <div class="overflow-y-auto px-6 py-4">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Texto breve</label>
                        <input type="text" wire:model="edit_texto_breve"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-200">
                        @error('edit_texto_breve') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Descripción</label>
                        <textarea wire:model="edit_descripcion" rows="3"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-200"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Ubicación</label>
                        <input type="text" wire:model="edit_ubicacion" list="sugerencias-ubicacion" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <datalist id="sugerencias-ubicacion">
                            @foreach ($sugerenciasUbicacion as $sugerencia)
                                <option value="{{ $sugerencia }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Calle</label>
                        <input type="text" wire:model="edit_calle" list="sugerencias-calle" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <datalist id="sugerencias-calle">
                            @foreach ($sugerenciasCalle as $sugerencia)
                                <option value="{{ $sugerencia }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Prioridad</label>
                        <select wire:model="edit_prioridad" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach (\App\Models\Ticket::PRIORIDAD_HORAS as $p => $h)
                                <option value="{{ $p }}">{{ $p }}</option>
                            @endforeach
                            <option value="Programado Mensual">Programado Mensual</option>
                        </select>
                        @error('edit_prioridad') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Estado (Excel)</label>
                        <select wire:model.live="edit_estado" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($opcionesEstado as $opcion)
                                <option value="{{ $opcion }}">{{ $opcion }}</option>
                            @endforeach
                            <option value="{{ \App\Livewire\DetalleTicket::VALOR_OTRO }}">Otro… (escribir)</option>
                        </select>
                        @if ($edit_estado === \App\Livewire\DetalleTicket::VALOR_OTRO)
                            <input type="text" wire:model="edit_estado_otro" placeholder="Nuevo estado" class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('edit_estado_otro') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @endif
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Estatus</label>
                        <select wire:model.live="edit_estatus" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($opcionesEstatus as $opcion)
                                <option value="{{ $opcion }}">{{ $opcion }}</option>
                            @endforeach
                            <option value="{{ \App\Livewire\DetalleTicket::VALOR_OTRO }}">Otro… (escribir)</option>
                        </select>
                        @if ($edit_estatus === \App\Livewire\DetalleTicket::VALOR_OTRO)
                            <input type="text" wire:model="edit_estatus_otro" placeholder="Nuevo estatus" class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('edit_estatus_otro') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @endif
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Lo resolvió</label>
                        <input type="text" wire:model="edit_lo_resolvio" list="sugerencias-resolvio" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <datalist id="sugerencias-resolvio">
                            @foreach ($sugerenciasResolvio as $sugerencia)
                                <option value="{{ $sugerencia }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">Resolución (Excel)</label>
                        <textarea wire:model="edit_comentarios" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                </div>
                </div>{{-- /overflow-y-auto --}}

                <div class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
                    <button wire:click="$set('mostrarEditar', false)" class="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">Cancelar</button>
                    <button wire:click="guardarEdicion" wire:loading.attr="disabled" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 disabled:opacity-50">💾 Guardar cambios</button>
                </div>
            </div>
        </div>
    @endif
</div>
