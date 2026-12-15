<div class="space-y-5">
    {{-- 1) SUBIR ARCHIVO --}}
    <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
        <h2 class="font-display font-semibold text-slate-900 dark:text-white">1. Subí el Excel</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            Formato <code class="rounded bg-slate-200 dark:bg-white/10 px-1">.xlsx</code>.
            El mismo archivo <strong class="text-slate-900 dark:text-white">no se puede subir dos veces</strong>. Los tickets nuevos se insertan;
            si un ticket ya existe y el archivo trae <strong class="text-slate-900 dark:text-white">cambios</strong>, se actualizan solo esos campos
            (el N° de orden se repite en distintos sitios, por eso se compara también con ubicación y fecha).
        </p>

        <div class="mt-4">
            <input type="file" wire:model.live="archivo" accept=".xlsx,.csv"
                   class="block w-full text-sm text-slate-500 dark:text-slate-400 file:mr-3 file:rounded-lg file:border-0 file:bg-cy-500 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-cy-400">
            <div wire:loading wire:subject="archivo" class="mt-2 text-sm text-slate-500 dark:text-slate-400">⏳ Leyendo archivo…</div>
            @error('archivo') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            @if ($hashArchivo && ! $errors->has('archivo'))
                <p class="mt-2 text-xs text-slate-500">🔑 Archivo listo (hash calculado, se evitarán re-subidas)</p>
            @endif
        </div>
    </div>

    {{-- 2) ELEGIR HOJAS --}}
    @if ($hojas)
        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">2. Elegí las hojas</h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Marcá una o más hojas y después cargá la vista previa con el botón.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($hojas as $nombre => $cantidadFilas)
                    @php($esTicket = in_array($nombre, \App\Services\Importacion\ImportadorTickets::HOJAS_TICKETS, true))
                    <label class="flex items-center gap-2 rounded-full px-3 py-1.5 ring-1 transition cursor-pointer
                           {{ in_array($nombre, $hojasSeleccionadas) ? 'bg-cy-500 text-white ring-cy-500 shadow-lg shadow-cy-500/20' : ($esTicket ? 'bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10' : 'bg-slate-200 dark:bg-slate-700/50 text-slate-500 dark:text-slate-400 ring-slate-500/20') }}">
                        <input type="checkbox" wire:model.live="hojasSeleccionadas" value="{{ $nombre }}"
                               class="rounded text-cyan-600 dark:text-cy-400 ring-offset-night-800 focus:ring-cy-400">
                        {{ $nombre }} <span class="ml-1 text-xs opacity-70">({{ $cantidadFilas }})</span>
                        @unless($esTicket) <span class="ml-1 text-xs text-slate-500">· no es ticket</span> @endunless
                    </label>
                @endforeach
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-slate-200 dark:border-white/10 pt-4">
                <button type="button"
                        id="btn-cargar-preview"
                        wire:click="cargarPreview"
                        wire:loading.attr="disabled"
                        wire:target="cargarPreview"
                        @disabled(count($hojasSeleccionadas) === 0)
                        class="inline-flex items-center gap-2 rounded-xl bg-cy-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 disabled:cursor-not-allowed disabled:opacity-40 transition-colors active:scale-95">
                    <span wire:loading.remove wire:target="cargarPreview">👁️ Cargar vista previa de hojas seleccionadas</span>
                    <span wire:loading wire:target="cargarPreview">⏳ Cargando vista previa…</span>
                </button>
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    {{ count($hojasSeleccionadas) }} hoja(s) marcada(s)
                </span>
            </div>
        </div>
    @endif

    {{-- 3) PREVIEW --}}
    @if (count($hojasSeleccionadas) > 0 && $columnas)
        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-semibold text-slate-900 dark:text-white">3. Revisá los datos</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        @if (count($hojasSeleccionadas) === 1)
                            Hoja <strong class="text-slate-900 dark:text-white">{{ $hojasSeleccionadas[0] }}</strong>
                        @else
                            <strong class="text-slate-900 dark:text-white">{{ count($hojasSeleccionadas) }} hojas seleccionadas</strong>
                            <span class="text-xs">({{ implode(', ', $hojasSeleccionadas) }})</span>
                        @endif
                        · {{ number_format($totalFilas, 0, ',', '.') }} filas en el Excel
                        @if ($ignoradas) · {{ $ignoradas }} fila(s) vacías o sin N° de orden ignoradas @endif
                        @if ($nuevos) · <span class="text-emerald-600 dark:text-emerald-400">{{ $nuevos }} nuevo(s)</span> @endif
                        @if ($modificados) · <span class="text-amber-600 dark:text-amber-400">{{ $modificados }} con cambios (se actualizarán)</span> @endif
                        @if ($sinCambios) · <span class="text-slate-500 dark:text-slate-400">{{ $sinCambios }} sin cambios (se omiten)</span> @endif
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    @if ($resultado)
                        <span class="rounded-xl bg-emerald-500/10 px-3 py-2 text-sm font-medium text-emerald-600 dark:text-emerald-400 ring-1 ring-emerald-500/20">
                            ✅ {{ number_format($resultado['importados'], 0, ',', '.') }} nuevos
                            @if (! empty($resultado['modificados'])) · ✏️ {{ $resultado['modificados'] }} actualizados @endif
                            @if (! empty($resultado['sin_cambios'])) · {{ $resultado['sin_cambios'] }} sin cambios @endif
                            @if (count($resultado['fallidos'])) · ❌ {{ count($resultado['fallidos']) }} fallidos @endif
                        </span>
                        <button wire:click="reiniciar" class="rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-4 py-2 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors active:scale-95">Importar otra hoja</button>
                    @else
                        <button wire:click="importar" wire:loading.attr="disabled" wire:target="importar"
                                id="btn-confirmar-importacion"
                                @disabled(count($hojasSeleccionadas) === 0)
                                class="rounded-xl bg-emerald-500 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-emerald-500/20 hover:bg-emerald-400 disabled:cursor-not-allowed disabled:opacity-40 transition-colors active:scale-95">
                            <span wire:loading.remove wire:target="importar">✅ Confirmar e importar {{ number_format($totalFilas, 0, ',', '.') }} tickets</span>
                            <span wire:loading wire:target="importar">⏳ Importando…</span>
                        </button>
                    @endif
                </div>
            </div>

            @if ($resultado && count($resultado['fallidos']))
                <div class="mt-3 rounded-xl bg-red-500/10 p-3 text-sm text-red-600 dark:text-red-300 ring-1 ring-red-500/20">
                    <strong class="text-slate-900 dark:text-white">Filas con error:</strong>
                    <ul class="mt-1 list-inside list-disc text-slate-600 dark:text-slate-300">
                        @foreach (array_slice($resultado['fallidos'], 0, 20) as $fila => $error)
                            <li>Fila {{ $fila }}: {{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mt-4 max-h-[28rem] overflow-auto rounded-lg border border-slate-200 dark:border-white/10">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-white/5 text-xs">
                    <thead class="sticky top-0 bg-slate-100 dark:bg-white/5">
                        <tr>
                            <th class="whitespace-nowrap px-2 py-2 text-left font-semibold text-slate-500 dark:text-slate-400">#</th>
                            @foreach ($columnas as $columna)
                                <th class="whitespace-nowrap px-2 py-2 text-left font-semibold text-slate-500 dark:text-slate-400" title="{{ $columna }}">{{ $columna }}</th>
                            @endforeach
                            <th class="whitespace-nowrap px-2 py-2 text-left font-semibold text-slate-500 dark:text-slate-400">aviso</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-white/5 bg-white dark:bg-night-800">
                        @foreach ($filas as $fila)
                            <tr class="hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                                <td class="whitespace-nowrap px-2 py-1.5 text-slate-500">{{ $fila['_fila'] ?? '' }}</td>
                                @foreach ($columnas as $columna)
                                    <td class="max-w-[22rem] truncate px-2 py-1.5 text-slate-500 dark:text-slate-400" title="{{ $fila[$this->campoDe($columna)] ?? '' }}">{{ $fila[$this->campoDe($columna)] ?? '' }}</td>
                                @endforeach
                                <td class="whitespace-nowrap px-2 py-1.5">
                                    @if ($fila['_duplicado'] ?? false) <span class="rounded bg-amber-500/10 px-1.5 py-0.5 text-amber-600 dark:text-amber-400">repetido</span> @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($totalFilas > $filasMostradas)
                <p class="mt-2 text-xs text-slate-500">Mostrando las primeras {{ $filasMostradas }} de {{ number_format($totalFilas, 0, ',', '.') }} filas. Al importar se insertan <strong class="text-slate-900 dark:text-white">todas</strong>.</p>
            @endif
        </div>
    @endif
</div>
