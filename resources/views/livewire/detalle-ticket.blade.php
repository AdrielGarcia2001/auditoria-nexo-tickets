<div class="space-y-4">
    {{-- CABECERA --}}
    <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('tickets.index') }}" class="text-sm text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors">← Volver al listado</a>
                <h1 class="mt-1 font-mono text-xl font-bold text-slate-900 dark:text-white">
                    #{{ $ticket->numero_orden }}
                    @if ($ticket->reabierto)
                        <span class="ml-1 rounded bg-purple-500/10 px-2 py-0.5 text-xs font-sans text-purple-600 dark:text-purple-400 border border-purple-500/20">REABIERTO</span>
                    @endif
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">{{ $ticket->texto_breve }}</p>
                <p class="text-xs text-slate-500">{{ $ticket->ubicacion }} · {{ $ticket->calle }} · {{ $ticket->provincia_nombre }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                @include('partials.badge-estado', ['estado' => $ticket->estado_workflow])
                <span class="rounded-full px-2 py-0.5 font-semibold ring-1 {{ $ticket->tipo === 'preventivo' ? 'bg-cy-500/10 text-cyan-600 dark:text-cy-400 ring-cy-500/20' : 'bg-orange-500/10 text-orange-600 dark:text-orange-400 ring-orange-500/20' }}">{{ $ticket->tipo }}</span>
                @include('partials.badge-prioridad', ['prioridad' => $ticket->prioridad])
                @if ($ticket->slaIncumplido())
                    <span class="rounded-full px-2 py-0.5 font-semibold ring-1 bg-red-500/10 text-red-600 dark:text-red-400 ring-red-500/20" title="Vencía el {{ $ticket->sla_vencimiento->format('d/m/Y H:i') }}">
                        SLA vencido (no se cumplió)
                    </span>
                @elseif ($ticket->sla_vencimiento)
                    <span class="rounded-full px-2 py-0.5 font-semibold ring-1
                        {{ $ticket->slaPorVencer() ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 ring-amber-500/20' : 'bg-slate-700/10 text-slate-500 dark:text-slate-400 ring-slate-500/20' }}">
                        SLA {{ $ticket->sla_vencimiento->format('d/m/Y H:i') }}
                    </span>
                @else
                    <span class="rounded-full bg-slate-700/10 px-2 py-0.5 font-semibold text-slate-500 ring-1 ring-slate-500/20">SIN SLA</span>
                @endif
            </div>
        </div>

        @if ($exito)
            <div class="mt-3 rounded-xl bg-emerald-500/10 px-3 py-2 text-sm text-emerald-600 dark:text-emerald-300 ring-1 ring-emerald-500/20">{{ $exito }}</div>
        @endif
        @if ($errorAccion)
            <div class="mt-3 rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-300 ring-1 ring-red-500/20">{{ $errorAccion }}</div>
        @endif

        <div class="mt-4 flex flex-wrap gap-2">
            @if ($puedeResolver)
                <button wire:click="$toggle('mostrarResolver')" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-600 dark:bg-emerald-400 dark:text-emerald-950 dark:hover:bg-emerald-300 transition-colors active:scale-95"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg> Resolver ticket</button>
            @endif
            @if ($puedeCerrar)
                <button wire:click="$toggle('mostrarCerrar')" class="inline-flex items-center gap-2 rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white hover:bg-cy-700 dark:bg-cy-400 dark:text-night-900 dark:hover:bg-cy-300 transition-colors active:scale-95"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path stroke-linecap="round" d="M8 11V8a4 4 0 0 1 8 0v3"/></svg> Cerrar ticket</button>
            @endif
            @if ($puedeReabrir)
                <button wire:click="$toggle('mostrarReabrir')" class="inline-flex items-center gap-2 rounded-xl bg-purple-500/10 px-4 py-2 text-sm font-semibold text-purple-700 dark:text-purple-300 border border-purple-500/20 hover:bg-purple-500/20 transition-colors active:scale-95"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 10a8 8 0 1 1 2.2 6.2"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v-6h6"/></svg> Reabrir</button>
            @endif
            @if ($puedeAsignar)
                <button wire:click="$toggle('mostrarAsignar')" class="inline-flex items-center gap-2 rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-4 py-2 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors active:scale-95">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8.5" r="3.2"/><path stroke-linecap="round" d="M3.5 19c1-2.4 3-3.7 5.5-3.7s4.5 1.3 5.5 3.7"/></svg> {{ $ticket->tecnicos->isEmpty() ? 'Asignar técnicos' : 'Reasignar' }}
                </button>
            @endif

            @if ($usuario->puedeGestionar())
                <button wire:click="abrirEditar" class="inline-flex items-center gap-2 rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-4 py-2 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors active:scale-95">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linejoin="round" d="M12 20h9"/><path stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg> Editar datos
                </button>
            @endif
            @if ($ticket->drive_folder_url)
                <a href="{{ $ticket->drive_folder_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-4 py-2 text-sm font-semibold text-cy-500 dark:text-cy-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-cy-700 dark:hover:text-cy-300 transition-colors active:scale-95"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linejoin="round" d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z"/></svg> Carpeta en Drive</a>
            @endif
        </div>

        {{-- formularios de accion --}}
        @if ($mostrarResolver)
            <div class="mt-3 rounded-xl bg-emerald-500/10 p-4 border border-emerald-500/20">
                <label class="block text-sm font-medium text-emerald-600 dark:text-emerald-300">Comentario de resolución (opcional, se guarda en Drive)</label>
                <textarea wire:model="comentarioResolucion" rows="2" class="mt-1 w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors"></textarea>
                <div class="mt-2 flex gap-2">
                    <button wire:click="resolver" wire:loading.attr="disabled" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-600 dark:bg-emerald-400 dark:text-emerald-950 dark:hover:bg-emerald-300 disabled:opacity-50 disabled:cursor-not-allowed transition-colors active:scale-95">Confirmar resolución</button>
                    <button wire:click="$toggle('mostrarResolver')" class="rounded-xl px-4 py-2 text-sm text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors">Cancelar</button>
                </div>
            </div>
        @endif

        @if ($mostrarCerrar)
            <div class="mt-3 rounded-xl bg-slate-200 dark:bg-white/10 p-4 border border-slate-200 dark:border-white/10">
                <label class="mb-1 block text-sm font-medium text-slate-600 dark:text-slate-300">Comentario de cierre (opcional)</label>
                <textarea wire:model="comentarioCierre" rows="2" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors"></textarea>
                <div class="mt-2 flex gap-2">
                    <button wire:click="cerrar" wire:loading.attr="disabled" class="inline-flex items-center gap-2 rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white hover:bg-cy-700 dark:bg-cy-400 dark:text-night-900 dark:hover:bg-cy-300 disabled:opacity-50 disabled:cursor-not-allowed transition-colors active:scale-95"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path stroke-linecap="round" d="M8 11V8a4 4 0 0 1 8 0v3"/></svg> Confirmar cierre</button>
                    <button wire:click="$toggle('mostrarCerrar')" class="rounded-xl px-4 py-2 text-sm text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors">Cancelar</button>
                </div>
            </div>
        @endif

        @if ($mostrarReabrir)
            <div class="mt-3 rounded-xl bg-purple-500/10 p-4 border border-purple-500/20">
                <label class="flex items-center gap-2 text-sm font-medium text-purple-600 dark:text-purple-300">
                    <input type="checkbox" wire:model="convertirACorrectivo" class="rounded border-purple-500 text-purple-500 focus:ring-purple-500"> Cambiar de preventivo a correctivo al reabrir
                </label>
                <label class="mt-2 block text-sm font-medium text-purple-600 dark:text-purple-300">Motivo de reapertura (obligatorio)</label>
                <textarea wire:model="motivoReapertura" rows="2" required class="mt-1 w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors"></textarea>
                <div class="mt-2 flex gap-2">
                    <button wire:click="reabrir" wire:loading.attr="disabled" class="rounded-xl bg-purple-700 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors active:scale-95">Confirmar reapertura</button>
                    <button wire:click="$toggle('mostrarReabrir')" class="rounded-xl px-4 py-2 text-sm text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors">Cancelar</button>
                </div>
            </div>
        @endif

        @if ($mostrarAsignar)
            <div class="mt-3 rounded-xl bg-cy-500/10 p-4 border border-cy-500/20">
                <p class="text-sm font-medium text-cyan-700 dark:text-cyan-300">Elegí los técnicos (máx. {{ $ticket->limiteTecnicos() }} para {{ $ticket->area() }}):</p>
                <div class="mt-2 grid grid-cols-1 gap-1 sm:grid-cols-2">
                    @forelse ($tecnicosDisponibles as $tecnico)
                        <label class="flex items-center gap-2 rounded-xl bg-slate-100 dark:bg-white/5 px-2 py-1.5 text-sm border border-slate-200 dark:border-white/5 hover:bg-slate-200 dark:hover:bg-white/10 transition-colors">
                            <input type="checkbox" wire:model.live="tecnicosSeleccionados" value="{{ $tecnico->id }}" class="rounded border-slate-500 text-cyan-600 dark:text-cy-400 focus:ring-cy-400">
                            {{ $tecnico->name }} <span class="text-xs text-slate-500">({{ $tecnico->area ?? 'sin área' }})</span>
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">No hay técnicos disponibles para asignar.</p>
                    @endforelse
                </div>
                <div class="mt-3 flex gap-2">
                    <button wire:click="guardarAsignacion" wire:loading.attr="disabled" class="rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white hover:bg-cy-700 dark:bg-cy-400 dark:text-night-900 dark:hover:bg-cy-300 disabled:opacity-50 disabled:cursor-not-allowed transition-colors active:scale-95">Guardar asignación</button>
                    <button wire:click="$toggle('mostrarAsignar')" class="rounded-xl px-4 py-2 text-sm text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors">Cancelar</button>
                </div>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        {{-- COLUMNA IZQUIERDA: DATOS DEL EXCEL --}}
        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
                <h2 class="font-display font-semibold text-slate-900 dark:text-white">Datos del Excel</h2>
                <dl class="mt-3 grid grid-cols-1 gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                    @php
                        // Clase en lenguaje claro (FSMA=Correctivo, FSMC=Preventivo segun
                        // los datos reales); el codigo sigue siendo el valor guardado.
                        $claseLegible = match ($ticket->clase_orden) {
                            'FSMA' => 'Correctivo',
                            'FSMC' => 'Preventivo',
                            default => $ticket->clase_orden ?: ucfirst((string) ($ticket->tipo ?? '')),
                        };
                        $tieneValor = fn ($valor) => $valor !== null && !(is_string($valor) && trim($valor) === '');
                        $campos = array_filter([
                            'MDA' => $ticket->mda,
                            'N° ORDEN' => $ticket->numero_orden,
                            'CLASE ORDEN' => $tieneValor($claseLegible) ? $claseLegible : null,
                            'FECHA ENTRADA' => $ticket->fecha_entrada?->format('d/m/Y'),
                            'TEXTO BREVE' => $ticket->texto_breve,
                            'CALLE' => $ticket->calle,
                            'UBICACION' => $ticket->ubicacion,
                            'PROVINCIA' => $ticket->provincia_nombre ?: $ticket->sitio?->provincia_nombre ?: $ticket->provincia_codigo,
                            'INICIO EXTREMA' => $ticket->inicio_extrema?->format('d/m/Y'),
                            'FIN EXTREMA' => $ticket->fin_extrema?->format('d/m/Y'),
                            'PRIORIDAD' => $ticket->prioridad,
                            'AÑO' => $ticket->anio,
                            'HOJA / FILA' => ($ticket->origen_hoja ? $ticket->origen_hoja.' · fila '.$ticket->fila_origen : null),
                        ], $tieneValor);
                        $camposResolucion = array_filter([
                            'LO RESOLVIÓ' => $ticket->lo_resolvio,
                            'FECHA DE RESOLUCIÓN' => $ticket->fecha_resolucion?->format('d/m/Y'),
                            'RESOLUCIÓN' => $ticket->comentarios,
                        ], $tieneValor);
                    @endphp
                    @foreach ($campos as $etiqueta => $valor)
                        <div class="flex gap-2 border-b border-slate-200 dark:border-white/5 py-1">
                            <dt class="w-44 shrink-0 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $etiqueta }}</dt>
                            <dd class="min-w-0 flex-1 break-words text-slate-600 dark:text-slate-300">{{ $valor }}</dd>
                        </div>
                    @endforeach
                    @if ($camposResolucion !== [])
                        <h3 class="col-span-full mt-3 text-xs font-bold uppercase tracking-wide text-slate-400 dark:text-slate-500">Resolución</h3>
                        @foreach ($camposResolucion as $etiqueta => $valor)
                            <div class="flex gap-2 border-b border-slate-200 dark:border-white/5 py-1">
                                <dt class="w-44 shrink-0 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $etiqueta }}</dt>
                                <dd class="min-w-0 flex-1 break-words text-slate-600 dark:text-slate-300">{{ $valor }}</dd>
                            </div>
                        @endforeach
                    @endif
                </dl>
            </div>

            @if ($ticket->descripcion)
                <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
                    <h2 class="font-display font-semibold text-slate-900 dark:text-white">Descripción</h2>
                    <p class="mt-2 max-h-64 overflow-auto whitespace-pre-line text-sm text-slate-500 dark:text-slate-400">{{ $ticket->descripcion }}</p>
                </div>
            @endif


        </div>

        {{-- COLUMNA DERECHA --}}
        <div class="space-y-4">
            {{-- tecnicos asignados --}}
            <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
                <h2 class="font-display font-semibold text-slate-900 dark:text-white">Técnicos</h2>
                @if ($ticket->tecnicos->isEmpty())
                    <p class="mt-2 text-sm text-slate-500">Sin asignar.</p>
                @else
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach ($ticket->tecnicos as $tecnico)
                            <li class="flex items-center justify-between rounded-xl bg-slate-100 dark:bg-white/5 px-2 py-1.5 border border-slate-200 dark:border-white/5">
                                <span class="text-slate-600 dark:text-slate-300">{{ $tecnico->name }}</span><span class="text-xs text-slate-500">{{ $tecnico->area }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- documentacion fotografica --}}
            <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
                <h2 class="font-display font-semibold text-slate-900 dark:text-white">Documentación fotográfica @if ($ticket->tipo === 'preventivo') <span class="text-sm font-medium text-slate-400 dark:text-slate-500">(opcional)</span> @endif</h2>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    @if ($ticket->esDocumentacionCompleta())
                        <span class="rounded-full bg-emerald-500/10 px-3 py-1 text-sm font-semibold text-emerald-600 dark:text-emerald-400 ring-1 ring-emerald-500/20">COMPLETA</span>
                    @else
                        <span class="rounded-full bg-amber-500/10 px-3 py-1 text-sm font-semibold text-amber-600 dark:text-amber-400 ring-1 ring-amber-500/20">PENDIENTE</span>
                    @endif
                </div>
                @if ($ticket->documentacion_marcada_por)
                    <p class="mt-2 text-xs text-slate-500">Marcada por {{ $ticket->documentacionMarcadaPor?->name }} · {{ $ticket->documentacion_marcada_at?->format('d/m/Y H:i') }}</p>
                @endif
                @if ($puedeMarcarDocumentacion)
                    <div class="mt-3">
                        @if ($ticket->esDocumentacionCompleta())
                            <button wire:click="marcarDocumentacion('pendiente')" wire:loading.attr="disabled" class="rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-4 py-2 text-sm font-semibold text-amber-600 dark:text-amber-400 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-amber-600 dark:hover:text-amber-300 transition-colors disabled:opacity-50 disabled:cursor-not-allowed active:scale-95">Devolver a PENDIENTE</button>
                        @else
                            <button wire:click="marcarDocumentacion('completa')" wire:loading.attr="disabled" class="rounded-xl bg-emerald-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-emerald-500/20 hover:bg-emerald-400 disabled:opacity-50 disabled:cursor-not-allowed transition-colors active:scale-95">Marcar COMPLETA</button>
                        @endif
                    </div>
                @endif
            </div>

            {{-- fotos (tecnicos y admin): camara PWA + galeria multiple, con seleccion previa --}}
            @if ($usuario->isTecnico() || $usuario->isAdmin())
                <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
                    <h2 class="font-display font-semibold text-slate-900 dark:text-white">Fotos</h2>
                    @if ($ticket->fotos->isNotEmpty())
                        <div class="mt-2 grid grid-cols-3 gap-2">
                            @foreach ($ticket->fotos as $foto)
                                <div class="relative">
                                    <a href="{{ route('fotos.archivo', [$foto, 'derivado']) }}" target="_blank" rel="noopener" class="group relative block aspect-square overflow-hidden rounded-lg border border-slate-200 dark:border-white/10">
                                        <img src="{{ route('fotos.archivo', [$foto, 'miniatura']) }}" alt="Foto" class="h-full w-full object-cover">
                                    </a>
                                    @can('deletePhoto', $foto)
                                        <button type="button" wire:click="eliminarFoto({{ $foto->id }})" wire:confirm="¿Eliminar esta foto? Se guarda el registro de la eliminación."
                                                aria-label="Eliminar foto" title="Eliminar foto"
                                                class="absolute right-1 top-1 z-10 flex h-6 w-6 items-center justify-center rounded-full bg-black/60 text-sm leading-none text-white transition hover:bg-red-600">
                                            ×
                                        </button>
                                    @endcan
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-3 space-y-3 border-t border-slate-200 dark:border-white/10 pt-3">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">📸 Tomar fotografía</label>
                            <input type="file" wire:model="fotoCamara" accept="image/*" capture="environment"
                                   class="block w-full text-xs text-slate-500 dark:text-slate-400 file:mr-2 file:rounded-lg file:border-0 file:bg-cy-500 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-cy-400">
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Abre la cámara trasera si tu navegador lo permite; si no, elegí imágenes desde la galería.</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">🖼️ Elegir de galería (varias)</label>
                            <input type="file" wire:model="fotos" multiple accept="image/*"
                                   class="block w-full text-xs text-slate-500 dark:text-slate-400 file:mr-2 file:rounded-lg file:border-0 file:bg-cy-500 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-cy-400">
                        </div>
                        @error('fotos') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @error('fotos.*') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @error('fotos.0') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @error('fotoCamara') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                        @php
                            $seleccionadas = array_merge($fotos, $fotoCamara ? [$fotoCamara] : []);
                            $totalSeleccionado = array_sum(array_map(fn ($f) => $f->getSize(), $seleccionadas));
                        @endphp

                        @if (count($seleccionadas) > 0)
                            <p class="text-xs text-slate-500">{{ count($seleccionadas) }} foto(s) seleccionada(s) · {{ number_format($totalSeleccionado / 1024, 0) }} KB en total (máx. 60 MB por operación)</p>

                            <div class="grid grid-cols-3 gap-2">
                                @foreach ($fotos as $i => $tmp)
                                    <figure class="relative space-y-1">
                                        <img src="{{ $tmp->temporaryUrl() }}" alt="Foto seleccionada" class="aspect-square w-full rounded-lg object-cover border border-slate-200 dark:border-white/10">
                                        <button type="button" wire:click="quitarPendiente('galeria', {{ $i }})" aria-label="Quitar foto seleccionada" title="Quitar foto seleccionada"
                                                class="absolute right-1 top-1 z-10 flex h-6 w-6 items-center justify-center rounded-full bg-black/60 text-sm leading-none text-white transition hover:bg-red-600">×</button>
                                        <figcaption class="truncate text-[11px] text-slate-500">{{ $tmp->getClientOriginalName() }} ({{ number_format($tmp->getSize() / 1024, 0) }} KB)</figcaption>
                                    </figure>
                                @endforeach
                                @if ($fotoCamara)
                                    <figure class="relative space-y-1">
                                        <img src="{{ $fotoCamara->temporaryUrl() }}" alt="Foto de cámara" class="aspect-square w-full rounded-lg object-cover border border-slate-200 dark:border-white/10">
                                        <button type="button" wire:click="quitarPendiente('camara', 0)" aria-label="Quitar foto seleccionada" title="Quitar foto seleccionada"
                                                class="absolute right-1 top-1 z-10 flex h-6 w-6 items-center justify-center rounded-full bg-black/60 text-sm leading-none text-white transition hover:bg-red-600">×</button>
                                        <figcaption class="truncate text-[11px] text-slate-500">{{ $fotoCamara->getClientOriginalName() }} ({{ number_format($fotoCamara->getSize() / 1024, 0) }} KB)</figcaption>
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
                                class="w-full rounded-xl bg-cy-500 px-3 py-2 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 disabled:opacity-50 disabled:cursor-not-allowed transition-colors active:scale-95">
                            <span wire:loading.remove wire:target="subirFotos">Subir fotos (con GPS)</span>
                            <span wire:loading wire:target="subirFotos">⏳ Subiendo…</span>
                        </button>
                        <p class="text-[11px] text-slate-500">Una sola ubicación GPS por operación; si la denegás, las fotos se suben sin coordenadas. Máx. 10 archivos y 60 MB por operación.</p>

                        @if (!empty($resultadoLote))
                            <ul class="space-y-1 text-xs">
                                @foreach ($resultadoLote as $resultado)
                                    <li class="rounded-xl px-2 py-1.5 ring-1 {{ $resultado['estado'] === 'error' ? 'bg-red-500/10 text-red-600 dark:text-red-400 ring-red-500/20' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 ring-emerald-500/20' }}">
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
                <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
                    <h2 class="font-display font-semibold text-slate-900 dark:text-white">Fotos</h2>
                    <div class="mt-2 grid grid-cols-3 gap-2">
                        @foreach ($ticket->fotos as $foto)
                            <div class="relative">
                                <a href="{{ $foto->drive_url ?: route('fotos.archivo', [$foto, 'derivado']) }}" target="_blank" rel="noopener" class="group relative block aspect-square overflow-hidden rounded-lg border border-slate-200 dark:border-white/10">
                                    <img src="{{ route('fotos.archivo', [$foto, 'miniatura']) }}" alt="Foto" class="h-full w-full object-cover">
                                </a>
                                @can('deletePhoto', $foto)
                                    <button type="button" wire:click="eliminarFoto({{ $foto->id }})" wire:confirm="¿Eliminar esta foto? Se guarda el registro de la eliminación."
                                            aria-label="Eliminar foto" title="Eliminar foto"
                                            class="absolute right-1 top-1 z-10 flex h-6 w-6 items-center justify-center rounded-full bg-black/60 text-sm leading-none text-white transition hover:bg-red-600">
                                        ×
                                    </button>
                                @endcan
                            </div>
                            <p class="col-span-3 -mt-1 text-[11px] text-slate-500">{{ $foto->user?->name }} · {{ ($foto->tomada_at ?? $foto->created_at)?->format('d/m/Y H:i') }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- insumos (gestion) --}}
            @if ($usuario->puedeGestionar())
                <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
                    <h2 class="font-display font-semibold text-slate-900 dark:text-white">Insumos consumidos</h2>
                    @if ($consumibles->isNotEmpty())
                        <ul class="mt-2 space-y-1 text-sm">
                            @foreach ($consumibles as $consumible)
                                <li class="flex items-center justify-between rounded-xl bg-slate-100 dark:bg-white/5 px-2 py-1.5 border border-slate-200 dark:border-white/5">
                                    <span class="text-slate-600 dark:text-slate-300">{{ $consumible->articulo?->nombre_articulo ?? '—' }} <span class="text-xs text-slate-500">x{{ $consumible->cantidad_utilizada }}</span></span>
                                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">$ {{ number_format($consumible->gasto, 2, ',', '.') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-2 text-sm text-slate-500">Sin insumos registrados.</p>
                    @endif
                    <div class="mt-3 space-y-2 border-t border-slate-200 dark:border-white/10 pt-3">
                        <select wire:model.live="articuloId" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                            <option value="">— elegir insumo —</option>
                            @foreach ($articulos as $articulo)
                                <option value="{{ $articulo->id }}">{{ $articulo->nombre_articulo }} (stock: {{ $articulo->stock_actual }})</option>
                            @endforeach
                        </select>
                        <div class="flex gap-2">
                            <input type="number" wire:model="cantidad" min="1" value="1" class="w-20 rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                            <button wire:click="registrarConsumible" wire:loading.attr="disabled" @disabled(! $articuloId) class="flex-1 rounded-xl bg-cy-500 px-3 py-2 text-sm font-semibold text-white shadow-sm shadow-cy-500/20 hover:bg-cy-400 disabled:cursor-not-allowed disabled:opacity-50 transition-colors active:scale-95">Registrar insumo</button>
                        </div>
                        @error('articuloId') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @error('cantidad') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endif

            {{-- comentarios del equipo --}}
            <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
                <h2 class="font-display font-semibold text-slate-900 dark:text-white">Comentarios del equipo</h2>
                @unless ($usuario->isAuditor())
                    <div class="mt-2 flex gap-2">
                        <input type="text" wire:model="nuevoComentario" wire:keydown.enter="agregarComentario" placeholder="Escribí un comentario…" class="flex-1 rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        <button wire:click="agregarComentario" class="rounded-xl bg-cy-500 px-3 py-2 text-sm font-semibold text-white shadow-sm shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">➤</button>
                    </div>
                @endunless
                <ul class="mt-3 space-y-2">
                    @forelse ($ticket->comentariosSistema as $comentario)
                        <li class="rounded-xl bg-slate-100 dark:bg-white/5 p-2.5 text-sm border border-slate-200 dark:border-white/5">
                            <div class="flex items-center justify-between text-xs text-slate-500">
                                <span class="font-medium text-slate-600 dark:text-slate-300">{{ $comentario->user?->name }}</span>
                                <span>{{ $comentario->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                            <p class="mt-1 whitespace-pre-line text-slate-500 dark:text-slate-400">{{ $comentario->texto }}</p>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Sin comentarios.</li>
                    @endforelse
                </ul>
            </div>

            {{-- historial --}}
            <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
                <h2 class="font-display font-semibold text-slate-900 dark:text-white">Historial</h2>
                <ul class="mt-2 space-y-2 border-l border-slate-200 dark:border-white/10 pl-3 text-sm">
                    @forelse ($ticket->historial as $evento)
                        <li class="relative">
                            <span class="absolute -left-[1.4rem] top-1.5 h-2 w-2 rounded-full bg-slate-500"></span>
                            <div class="text-slate-600 dark:text-slate-300"><strong class="capitalize">{{ $evento->accion }}</strong></div>
                            <div class="text-xs text-slate-500">{{ $evento->user?->name }} · {{ $evento->created_at?->format('d/m/Y H:i') }}</div>
                            @if ($evento->accion === 'resuelto' && !empty($evento->detalles['tecnicos_resolutores']))
                                <div class="text-xs text-slate-500">Resolvieron: {{ collect($evento->detalles['tecnicos_resolutores'])->pluck('nombre')->join(', ') }}</div>
                            @endif
                            @if ($evento->accion === 'foto_eliminada')
                                <div class="text-xs text-slate-500">Foto eliminada: {{ $evento->detalles['nombre_original'] ?? $evento->detalles['foto_id'] ?? '' }}</div>
                            @endif
                        </li>
                    @empty
                        <li class="text-slate-500">Sin eventos.</li>
                    @endforelse
                </ul>
            </div>

            {{-- auditorias de trabajo (inmutables; solo auditor registra) --}}
            @if ($auditoriasTrabajos->isNotEmpty() || $puedeAuditar)
                <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
                    <h2 class="font-display font-semibold text-slate-900 dark:text-white">Auditorías de trabajos</h2>

                    <ul class="mt-3 space-y-2">
                        @forelse ($auditoriasTrabajos as $auditoria)
                            <li class="rounded-xl bg-slate-100 dark:bg-white/5 p-2.5 text-sm border border-slate-200 dark:border-white/5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold ring-1 {{ $auditoria->esConforme() ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 ring-emerald-500/20' : 'bg-amber-500/10 text-amber-600 dark:text-amber-400 ring-amber-500/20' }}">{{ $auditoria->resultadoLabel() }}</span>
                                    <span class="text-xs text-slate-500">{{ $auditoria->auditor?->name }} · {{ $auditoria->created_at?->format('d/m/Y H:i') }}</span>
                                </div>
                                @if ($auditoria->observaciones)
                                    <p class="mt-1 whitespace-pre-line text-slate-500 dark:text-slate-400">{{ $auditoria->observaciones }}</p>
                                @endif
                            </li>
                        @empty
                            <li class="text-sm text-slate-500">Sin auditorías registradas.</li>
                        @endforelse
                    </ul>

                    @if ($puedeAuditar)
                        <div class="mt-3 border-t border-slate-200 dark:border-white/10 pt-3">
                            @unless ($mostrarAuditoria)
                                <button wire:click="$toggle('mostrarAuditoria')" class="rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-colors active:scale-95">🔎 Registrar auditoría</button>
                            @else
                                <div class="space-y-2">
                                    <label class="block text-sm font-medium text-slate-600 dark:text-slate-300">Resultado</label>
                                    <select wire:model="auditoriaResultado" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                                        @foreach (\App\Models\AuditoriaTrabajo::RESULTADOS_LABELS as $valor => $label)
                                            <option value="{{ $valor }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('auditoriaResultado') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                                    <label class="block text-sm font-medium text-slate-600 dark:text-slate-300">Observaciones</label>
                                    <textarea wire:model="auditoriaObservaciones" rows="3" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors" placeholder="Qué se verificó y qué se observó (obligatorio salvo Conforme)"></textarea>
                                    @error('auditoriaObservaciones') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                                    <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                                        <input type="checkbox" wire:model="auditoriaNotificar" class="rounded border-slate-500 text-cyan-600 dark:text-cy-400 focus:ring-cy-400">
                                        Notificar al supervisor de la zona si hay observaciones
                                    </label>

                                    <div class="flex gap-2">
                                        <button wire:click="registrarAuditoria" wire:loading.attr="disabled" class="rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 disabled:opacity-50 disabled:cursor-not-allowed transition-colors active:scale-95">Guardar auditoría</button>
                                        <button wire:click="$toggle('mostrarAuditoria')" class="rounded-xl px-4 py-2 text-sm text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors">Cancelar</button>
                                    </div>
                                    <p class="text-[11px] text-slate-500">La auditoría queda registrada y no puede editarse ni eliminarse. No modifica el estado del ticket.</p>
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
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-night-900/60 p-4 backdrop-blur-sm">
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-white/10 px-6 py-4">
                    <h2 class="text-lg font-display font-semibold text-slate-900 dark:text-white">✏️ Editar datos del ticket</h2>
                    <button wire:click="$set('mostrarEditar', false)" class="text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors">✕</button>
                </div>

                <div class="overflow-y-auto px-6 py-4">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Texto breve</label>
                        <input type="text" wire:model="edit_texto_breve"
                               class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        @error('edit_texto_breve') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Descripción</label>
                        <textarea wire:model="edit_descripcion" rows="3"
                                  class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors"></textarea>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Ubicación</label>
                        <input type="text" wire:model="edit_ubicacion" list="sugerencias-ubicacion" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        <datalist id="sugerencias-ubicacion">
                            @foreach ($sugerenciasUbicacion as $sugerencia)
                                <option value="{{ $sugerencia }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Calle</label>
                        <input type="text" wire:model="edit_calle" list="sugerencias-calle" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        <datalist id="sugerencias-calle">
                            @foreach ($sugerenciasCalle as $sugerencia)
                                <option value="{{ $sugerencia }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Prioridad</label>
                        <select wire:model="edit_prioridad" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                            @foreach (\App\Models\Ticket::PRIORIDAD_HORAS as $p => $h)
                                <option value="{{ $p }}">{{ $p }}</option>
                            @endforeach
                            <option value="Programado Mensual">Programado Mensual</option>
                        </select>
                        @error('edit_prioridad') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Clase de orden</label>
                        <select wire:model="edit_clase_orden" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                            <option value="FSMA">Correctivo</option>
                            <option value="FSMC">Preventivo</option>
                        </select>
                        @error('edit_clase_orden') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Provincia</label>
                        <select wire:model="edit_provincia_codigo" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                            @foreach (\App\Livewire\DetalleTicket::PROVINCIAS as $codigoProvincia => $nombreProvincia)
                                <option value="{{ $codigoProvincia }}">{{ $nombreProvincia }}</option>
                            @endforeach
                            @if ($ticket->provincia_codigo && !isset(\App\Livewire\DetalleTicket::PROVINCIAS[$ticket->provincia_codigo]))
                                <option value="{{ $ticket->provincia_codigo }}">{{ $ticket->provincia_nombre ?: $ticket->provincia_codigo }}</option>
                            @endif
                        </select>
                        @error('edit_provincia_codigo') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Fecha de entrada</label>
                        <input type="date" wire:model="edit_fecha_entrada"
                               class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        @error('edit_fecha_entrada') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Fecha de salida</label>
                        <input type="date" wire:model="edit_fin_extrema"
                               class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors">
                        @error('edit_fin_extrema') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-slate-600 dark:text-slate-300">Resolución (Excel)</label>
                        <textarea wire:model="edit_comentarios" rows="3" class="w-full rounded-lg bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-cy-600 dark:focus:border-cy-400 focus:outline-none focus:ring-1 focus:ring-cy-400 transition-colors"></textarea>
                    </div>
                </div>
                </div>{{-- /overflow-y-auto --}}

                <div class="flex justify-end gap-2 border-t border-slate-200 dark:border-white/10 px-6 py-4">
                    <button wire:click="$set('mostrarEditar', false)" class="rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-4 py-2 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors active:scale-95">Cancelar</button>
                    <button wire:click="guardarEdicion" wire:loading.attr="disabled" class="rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 disabled:opacity-50 disabled:cursor-not-allowed transition-colors active:scale-95">💾 Guardar cambios</button>
                </div>
            </div>
        </div>
    @endif
</div>
