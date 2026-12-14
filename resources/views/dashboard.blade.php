@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php($hora = now()->hour)
    @php($saludo = $hora < 12 ? 'Buenos días' : ($hora < 20 ? 'Buenas tardes' : 'Buenas noches'))
    @php($cumplimiento = min(100, max(0, (float) ($stats['cumplimiento_sla'] ?? 0))))

    {{-- Encabezado --}}
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
            <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-cy-500 dark:text-cy-400">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M3 10h18M8 3v4m8-4v4"/>
                </svg>
                {{ ucfirst(now()->locale('es')->translatedFormat('l, j \\d\\e F \\d\\e Y')) }}
            </p>
            <h1 class="mt-1.5 font-display text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                {{ $saludo }}, {{ auth()->user()->name }}
            </h1>
            <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                @if ($usuario->isAdmin())
                    Hay <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $stats['nuevos'] ?? 0 }}</span> tickets activos{{ isset($stats['vencidos']) && $stats['vencidos'] > 0 ? ', de los cuales ' : '' }}@if (($stats['vencidos'] ?? 0) > 0)<span class="font-semibold text-red-600 dark:text-red-400">{{ $stats['vencidos'] }}</span> están fuera de SLA. @endif El cumplimiento de SLA del equipo es <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($stats['cumplimiento_sla'] ?? 0, 1) }}%</span>.
                @elseif ($usuario->isSupervisor())
                    Datos de tus zonas y técnicos asignados.
                @else
                    Tus tickets asignados.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-3">
            @if ($usuario->puedeGestionar())
                <a href="{{ route('tickets.crear') }}" class="btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                    Nuevo ticket
                </a>
            @endif
            <a href="{{ route('tickets.index') }}" class="btn-secondary">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="6" width="18" height="12" rx="2"/><path stroke-linecap="round" stroke-dasharray="2.5 2.5" d="M15.5 6v12"/></svg>
                Ver tickets
            </a>
        </div>
    </div>

    {{-- Indicadores (enlazados a la lista filtrada) --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('tickets.index') }}?filtroEstado=nuevo" class="card-panel kpi-link block p-5">
            <div class="flex items-start justify-between">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Tickets nuevos</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-cyan-50 text-cy-500 dark:bg-cy-400/10 dark:text-cy-300" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </span>
            </div>
            <p class="mt-2 text-3xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $stats['nuevos'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Creados hoy</p>
        </a>

        <a href="{{ route('tickets.index') }}?filtroEstado=resuelto" class="card-panel kpi-link block p-5">
            <div class="flex items-start justify-between">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Resueltos</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-400/10 dark:text-amber-300" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                </span>
            </div>
            <p class="mt-2 text-3xl font-bold tabular-nums text-amber-600 dark:text-amber-400">{{ $stats['resueltos'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Pendientes de cierre</p>
        </a>

        <a href="{{ route('tickets.index') }}?filtroEstado=cerrado" class="card-panel kpi-link block p-5">
            <div class="flex items-start justify-between">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Cerrados</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-400/10 dark:text-emerald-300" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3.75 6.75a8.25 8.25 0 1 1 8.25-8.25 8.25 8.25 0 0 1-8.25 8.25z"/></svg>
                </span>
            </div>
            <p class="mt-2 text-3xl font-bold tabular-nums text-emerald-600 dark:text-emerald-400">{{ $stats['cerrados'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Cerrados con auditoría</p>
        </a>

        <a href="{{ route('tickets.index') }}?filtroSla=vencido" class="card-panel kpi-link block p-5">
            <div class="flex items-start justify-between">
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400">SLA vencido</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-red-50 text-red-600 dark:bg-red-400/10 dark:text-red-300" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M10.3 3.9 1.8 18a2.25 2.25 0 0 0 2 3.4h16.4a2.25 2.25 0 0 0 2-3.4L13.7 3.9a2.25 2.25 0 0 0-3.4 0z"/></svg>
                </span>
            </div>
            <p class="mt-2 text-3xl font-bold tabular-nums text-red-600 dark:text-red-400">{{ $stats['vencidos'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Fuera de SLA · Ver los tickets</p>
        </a>
    </div>

    {{-- Segunda fila: cumplimiento + panel contextual --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-5">

        <section class="card-panel p-6 lg:col-span-2" aria-labelledby="titulo-cumplimiento">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="titulo-cumplimiento" class="font-display text-base font-bold text-slate-900 dark:text-white">Cumplimiento de SLA</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Tickets cerrados dentro del plazo del sitio.</p>
                </div>
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-cyan-50 text-cy-500 dark:bg-cy-400/10 dark:text-cy-300" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5V12l3 2"/></svg>
                </span>
            </div>
            <p class="mt-4 text-4xl font-bold tabular-nums text-slate-900 dark:text-white">{{ number_format($stats['cumplimiento_sla'] ?? 0, 1) }}<span class="text-xl text-slate-400">%</span></p>
            <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-200 dark:bg-white/10" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ number_format($cumplimiento, 1) }}" aria-label="Cumplimiento de SLA">
                <div class="h-full rounded-full bg-emerald-500 transition-[width] duration-500" style="width: {{ $cumplimiento }}%"></div>
            </div>
            <div class="mt-5 space-y-2 border-t border-slate-200 pt-4 text-sm dark:border-white/10">
                <a href="{{ route('tickets.index') }}?filtroSla=por_vencer" class="flex items-center justify-between rounded-lg px-2 py-1.5 transition-colors hover:bg-slate-100 dark:hover:bg-white/5">
                    <span class="text-slate-600 dark:text-slate-300">Por vencer en 24 h</span>
                    <span class="font-bold tabular-nums text-amber-600 dark:text-amber-400">{{ $stats['por_vencer'] ?? 0 }}</span>
                </a>
                <a href="{{ route('tickets.index') }}?filtroSla=vencido" class="flex items-center justify-between rounded-lg px-2 py-1.5 transition-colors hover:bg-slate-100 dark:hover:bg-white/5">
                    <span class="text-slate-600 dark:text-slate-300">Vencidos</span>
                    <span class="font-bold tabular-nums text-red-600 dark:text-red-400">{{ $stats['vencidos'] ?? 0 }}</span>
                </a>
            </div>
        </section>

        @if ($infoAdmin)
            <section class="card-panel p-6 lg:col-span-3" aria-labelledby="titulo-resumen">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="titulo-resumen" class="font-display text-base font-bold text-slate-900 dark:text-white">Resumen del sistema</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Datos generales de la operación.</p>
                    </div>
                    <a href="{{ route('control.index') }}" class="shrink-0 text-xs font-semibold text-cy-500 hover:underline dark:text-cy-400">Panel de control →</a>
                </div>
                <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ([[$infoAdmin['total_usuarios'], 'Usuarios'], [$infoAdmin['total_supervisores'], 'Supervisores'], [$infoAdmin['total_tecnicos'], 'Técnicos'], [$infoAdmin['total_zonas'], 'Zonas activas'], [$infoAdmin['total_sitios'], 'Sitios']] as [$valor, $etiqueta])
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center dark:border-white/10 dark:bg-white/5">
                            <p class="text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $valor }}</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $etiqueta }}</p>
                        </div>
                    @endforeach
                </div>
                <a href="{{ route('alertas.index') }}" class="mt-4 flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 transition-colors hover:bg-slate-50 dark:border-white/10 dark:hover:bg-white/5">
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Alertas sin leer</span>
                    <span class="inline-flex items-center gap-2">
                        <span class="text-lg font-bold tabular-nums text-slate-900 dark:text-white">{{ $stats['alertas_sin_leer'] ?? 0 }}</span>
                        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                    </span>
                </a>
            </section>
        @else
            <section class="card-panel p-6 lg:col-span-3" aria-labelledby="titulo-accesos">
                <h2 id="titulo-accesos" class="font-display text-base font-bold text-slate-900 dark:text-white">Accesos rápidos</h2>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Lo que sigue en tu jornada.</p>
                <div class="mt-4 divide-y divide-slate-200 dark:divide-white/10">
                    <a href="{{ route('mapa.index') }}" class="group flex items-center gap-3 rounded-lg px-2 py-3 transition-colors hover:bg-slate-100 dark:hover:bg-white/5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-cyan-50 text-cy-500 dark:bg-cy-400/10 dark:text-cy-300" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linejoin="round" d="M12 21s-6.5-5.1-6.5-10.5a6.5 6.5 0 1 1 13 0C18.5 15.9 12 21 12 21z"/><circle cx="12" cy="10.5" r="2.3"/></svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold text-slate-800 dark:text-slate-100">Mapa en vivo</span>
                            <span class="block truncate text-xs text-slate-500 dark:text-slate-400">Posición y recorrido de las cuadrillas</span>
                        </span>
                        <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                    </a>
                    @if ($usuario->puedeGestionar())
                        <a href="{{ route('importar.index') }}" class="group flex items-center gap-3 rounded-lg px-2 py-3 transition-colors hover:bg-slate-100 dark:hover:bg-white/5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-cyan-50 text-cy-500 dark:bg-cy-400/10 dark:text-cy-300" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v10m0 0 4-4m-4 4-4-4"/><path stroke-linecap="round" d="M4 15v3.5A1.5 1.5 0 0 0 5.5 20h13a1.5 1.5 0 0 0 1.5-1.5V15"/></svg>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-slate-800 dark:text-slate-100">Importar Excel</span>
                                <span class="block truncate text-xs text-slate-500 dark:text-slate-400">Cargar tickets nuevos desde planilla</span>
                            </span>
                            <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                        </a>
                    @endif
                    @if ($usuario->isAuditor())
                        <a href="{{ route('auditorias.index') }}" class="group flex items-center gap-3 rounded-lg px-2 py-3 transition-colors hover:bg-slate-100 dark:hover:bg-white/5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-cyan-50 text-cy-500 dark:bg-cy-400/10 dark:text-cy-300" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.8-3.8"/></svg>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-slate-800 dark:text-slate-100">Auditorías</span>
                                <span class="block truncate text-xs text-slate-500 dark:text-slate-400">Trabajos resueltos pendientes de revisión</span>
                            </span>
                            <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                        </a>
                    @endif
                    <a href="{{ route('perfil.index') }}" class="group flex items-center gap-3 rounded-lg px-2 py-3 transition-colors hover:bg-slate-100 dark:hover:bg-white/5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-cyan-50 text-cy-500 dark:bg-cy-400/10 dark:text-cy-300" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.6"/><path stroke-linecap="round" d="M5 19.5c1.4-2.8 3.9-4.2 7-4.2s5.6 1.4 7 4.2"/></svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold text-slate-800 dark:text-slate-100">Mi perfil</span>
                            <span class="block truncate text-xs text-slate-500 dark:text-slate-400">Datos personales y acceso</span>
                        </span>
                        <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                    </a>
                </div>
            </section>
        @endif
    </div>
@endsection
