<div class="space-y-4">

    {{-- totales --}}
    <div class="flex flex-wrap gap-2 text-sm">
        <span class="rounded-full bg-blue-50 dark:bg-blue-500/10 px-3 py-1 font-medium text-blue-700 dark:text-blue-300 ring-1 ring-blue-200 dark:ring-blue-500/20">
            {{ $totales['nuevos'] }} nuevos
        </span>
        <span class="rounded-full bg-amber-50 dark:bg-amber-500/10 px-3 py-1 font-medium text-amber-700 dark:text-amber-300 ring-1 ring-amber-200 dark:ring-amber-500/20">
            {{ $totales['resueltos'] }} resueltos
        </span>
        <span class="rounded-full bg-emerald-50 dark:bg-emerald-500/10 px-3 py-1 font-medium text-emerald-700 dark:text-emerald-300 ring-1 ring-emerald-200 dark:ring-emerald-500/20">
            {{ $totales['cerrados'] }} cerrados
        </span>
    </div>

    {{-- filtros --}}
    <div class="rounded-xl bg-white dark:bg-night-800 p-4 shadow-sm ring-1 ring-slate-200 dark:ring-white/10">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="sm:col-span-2">
                <input type="search" wire:model.live.debounce.400ms="busqueda"
                       placeholder="Buscar N° de orden, asunto, sitio, calle…"
                       class="w-full rounded-lg bg-white dark:bg-white/5 text-slate-900 dark:text-slate-200 border border-slate-300 dark:border-white/10 px-3 py-2 text-sm focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-500/40 dark:focus:ring-cy-400/40">
            </div>

            <select aria-label="Estado" wire:model.live="filtroEstado" wire:change="actualizar"
                    class="rounded-lg bg-white dark:bg-white/5 text-slate-900 dark:text-slate-200 border border-slate-300 dark:border-white/10 px-3 py-2 text-sm">
                <option value="">Todos los estados</option>
                <option value="nuevo">Nuevo</option>
                <option value="resuelto">Resuelto</option>
                <option value="cerrado">Cerrado</option>
            </select>

            <select aria-label="Tipo" wire:model.live="filtroTipo" wire:change="actualizar"
                    class="rounded-lg bg-white dark:bg-white/5 text-slate-900 dark:text-slate-200 border border-slate-300 dark:border-white/10 px-3 py-2 text-sm">
                <option value="">Todos los tipos</option>
                <option value="correctivo">Correctivo</option>
                <option value="preventivo">Preventivo</option>
            </select>

            <select aria-label="Prioridad" wire:model.live="filtroPrioridad" wire:change="actualizar"
                    class="rounded-lg bg-white dark:bg-white/5 text-slate-900 dark:text-slate-200 border border-slate-300 dark:border-white/10 px-3 py-2 text-sm">
                <option value="">Toda prioridad</option>
                @foreach ($prioridades as $prioridad)
                    <option value="{{ $prioridad }}">{{ $prioridad }}</option>
                @endforeach
            </select>

            <select aria-label="Área" wire:model.live="filtroArea" wire:change="actualizar"
                    class="rounded-lg bg-white dark:bg-white/5 text-slate-900 dark:text-slate-200 border border-slate-300 dark:border-white/10 px-3 py-2 text-sm">
                <option value="">Toda área</option>
                <option value="mantenimiento">Mantenimiento</option>
                <option value="limpieza">Limpieza</option>
            </select>

            <select aria-label="SLA" wire:model.live="filtroSla" wire:change="actualizar"
                    class="rounded-lg bg-white dark:bg-white/5 text-slate-900 dark:text-slate-200 border border-slate-300 dark:border-white/10 px-3 py-2 text-sm">
                <option value="">Todo SLA</option>
                <option value="por_vencer">Por vencer (24h)</option>
                <option value="vencido">Vencido</option>
            </select>

            <select aria-label="Orden" wire:model.live="orden" wire:change="actualizar"
                    class="rounded-lg bg-white dark:bg-white/5 text-slate-900 dark:text-slate-200 border border-slate-300 dark:border-white/10 px-3 py-2 text-sm">
                <option value="fecha_entrada">Orden: más recientes</option>
                <option value="sla_vencimiento">Orden: SLA primero</option>
                <option value="prioridad">Orden: prioridad</option>
            </select>
        </div>

        <div class="mt-3 flex justify-end">
            <a href="{{ route('tickets.exportar', ['busqueda' => $busqueda, 'estado' => $filtroEstado, 'tipo' => $filtroTipo, 'prioridad' => $filtroPrioridad, 'area' => $filtroArea]) }}"
               class="inline-flex items-center gap-2 rounded-lg bg-white dark:bg-night-800 px-4 py-2 text-sm font-semibold text-emerald-700 dark:text-emerald-300 ring-1 ring-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 active:scale-95 transition">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v10m0 0 4-4m-4 4-4-4"/><path stroke-linecap="round" d="M4 15v3.5A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5V15"/></svg>
                Exportar a Excel (filtros actuales)
            </a>
        </div>
    </div>

    {{-- tabla --}}
    <div class="overflow-hidden rounded-xl bg-white dark:bg-night-800 shadow-sm ring-1 ring-slate-200 dark:ring-white/10">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-white/10 text-sm">
                <thead class="bg-slate-50 dark:bg-white/5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">N° Orden</th>
                        <th class="px-4 py-3">Sitio / Calle</th>
                        <th class="px-4 py-3">Asunto</th>
                        <th class="px-4 py-3">Prioridad</th>
                        <th class="px-4 py-3">SLA</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3">Técnicos</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    @forelse ($tickets as $ticket)
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/5">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-slate-900 dark:text-slate-100">
                                {{ $ticket->numero_orden }}
                                @if ($ticket->reabierto)
                                    <span class="ml-1 rounded bg-purple-100 px-1 text-[10px] text-purple-700 dark:text-purple-300">reabierto</span>
                                @endif
                                <div class="text-[10px] font-normal text-slate-500 dark:text-slate-400">
                                    <span class="mr-1 inline-block h-2 w-2 rounded-full align-middle {{ $ticket->tipo === 'preventivo' ? 'bg-blue-500' : 'bg-orange-500' }}" aria-hidden="true"></span>{{ $ticket->tipo }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                <div class="font-medium">{{ $ticket->ubicacion ?? $ticket->sitio?->nombre ?? '—' }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">{{ $ticket->calle }}</div>
                            </td>
                            <td class="max-w-[18rem] px-4 py-3">
                                <div class="truncate text-slate-700 dark:text-slate-300" title="{{ $ticket->texto_breve }}">
                                    {{ $ticket->texto_breve }}
                                </div>
                                @if ($ticket->origen_hoja)
                                    <div class="text-[10px] text-slate-500 dark:text-slate-400">hoja: {{ $ticket->origen_hoja }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @include('partials.badge-prioridad', ['prioridad' => $ticket->prioridad])
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs">
                                @if ($ticket->sla_vencimiento)
                                    @if ($ticket->slaIncumplido())
                                        <span class="font-semibold text-red-600 dark:text-red-400" title="Vencido el {{ $ticket->sla_vencimiento->format('d/m/Y H:i') }}">
                                            <svg class="inline h-3.5 w-3.5 align-[-2px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linejoin="round" d="M12 5.5 4 19h16L12 5.5z"/><path stroke-linecap="round" d="M12 10v3.5m0 3h.01"/></svg> vencido (no se cumplió)
                                        </span>
                                    @elseif ($ticket->slaVencido())
                                        <span class="font-semibold text-red-600 dark:text-red-400" title="Vencido el {{ $ticket->sla_vencimiento->format('d/m/Y H:i') }}">
                                            <svg class="inline h-3.5 w-3.5 align-[-2px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linejoin="round" d="M12 5.5 4 19h16L12 5.5z"/><path stroke-linecap="round" d="M12 10v3.5m0 3h.01"/></svg> vencido
                                        </span>
                                    @elseif ($ticket->slaPorVencer())
                                        <span class="font-semibold text-amber-600 dark:text-amber-400">
                                            <svg class="inline h-3.5 w-3.5 align-[-2px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5V12l3 2"/></svg> {{ $ticket->sla_vencimiento->diffForHumans() }}
                                        </span>
                                    @else
                                        <span class="text-slate-500">
                                            {{ $ticket->sla_vencimiento->format('d/m/Y') }}
                                        </span>
                                    @endif
                                @else
                                    <span class="text-slate-600 dark:text-slate-300">sin SLA</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @include('partials.badge-estado', ['estado' => $ticket->estado_workflow])
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-400">
                                @if ($ticket->tecnicos->isEmpty())
                                    <span class="text-slate-600 dark:text-slate-300">sin asignar</span>
                                @else
                                    {{ $ticket->tecnicos->pluck('name')->join(', ') }}
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('tickets.show', $ticket) }}"
                                   class="rounded-md bg-slate-100 dark:bg-slate-900 px-3 py-1.5 text-xs font-semibold text-slate-900 dark:text-white hover:bg-white dark:hover:bg-slate-700">
                                    Abrir
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                No hay tickets con esos filtros. 📭
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t border-slate-100 dark:border-white/10 px-4 py-3">
            {{ $tickets->links() }}
        </div>
    </div>
</div>
