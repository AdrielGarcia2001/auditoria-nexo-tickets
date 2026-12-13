@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    {{-- Hero section con saludo y stats rápidas --}}
    <div class="mb-6 rounded-2xl bg-gradient-to-br from-white dark:from-night-800 to-slate-100 dark:to-night-900 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-medium text-cyan-600 dark:text-cy-400 uppercase tracking-wider mb-1">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v3a1 1 0 001 1h3m3 0h3a1 1 0 001-1v-3m3 0l-4 4m-8 4l-4-4m0 0L3 17m9 4l7-7br"/>
                    </svg>
                    Domingo, 13 de diciembre de 2026
                </div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">
    Buen día, {{ auth()->user()->name }} 👋
</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-2xl">
                    @if ($usuario->isAdmin())
                        Hay <span class="font-semibold text-slate-900 dark:text-white">{{ $stats['nuevos'] ?? 0 }}</span> tickets activos, de los cuales <span class="font-semibold text-red-600 dark:text-red-400">{{ $stats['vencidos'] ?? 0 }}</span> están fuera de SLA. El cumplimiento de SLA del equipo es <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($stats['cumplimiento_sla'] ?? 0, 1) }}%</span>.
                    @elseif ($usuario->isSupervisor())
                        Datos de tus zonas y técnicos asignados.
                    @else
                        Tus tickets asignados.
                    @endif
                </p>
            </div>

            <div class="flex gap-3 pt-4 md:pt-0">
                <a href="{{ route('tickets.crear') }}"
                   class="flex items-center gap-2 rounded-xl bg-cy-500 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-cy-500/20 hover:bg-cy-400 transition-all active:scale-95">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Nuevo ticket
                </a>
                <a href="{{ route('tickets.index') }}"
                   class="flex items-center gap-2 rounded-xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 px-5 py-3 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-white/10 hover:text-slate-900 dark:hover:text-white transition-colors active:scale-95">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    Ver tickets
                </a>
            </div>
        </div>
    </div>

    {{-- Primera fila: tarjetas de métricas principales --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <div class="rounded-2xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 p-5 shadow-sm hover:bg-slate-200 dark:hover:bg-white/10 transition-colors group">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-slate-500 dark:text-slate-400">Tickets nuevos</div>
                <div class="p-2 bg-blue-500/10 rounded-lg text-blue-600 dark:text-blue-400 group-hover:bg-blue-500/20 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-bold text-slate-900 dark:text-white">{{ $stats['nuevos'] ?? 0 }}</div>
            <div class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">Creados hoy</div>
        </div>

        <div class="rounded-2xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 p-5 shadow-sm hover:bg-slate-200 dark:hover:bg-white/10 transition-colors group">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-slate-500 dark:text-slate-400">Resueltos (pendientes de cierre)</div>
                <div class="p-2 bg-amber-500/10 rounded-lg text-amber-600 dark:text-amber-400 group-hover:bg-amber-500/20 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-bold text-amber-600 dark:text-amber-400">{{ $stats['resueltos'] ?? 0 }}</div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">Pendientes de cierre</div>
        </div>

        <div class="rounded-2xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 p-5 shadow-sm hover:bg-slate-200 dark:hover:bg-white/10 transition-colors group">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-slate-500 dark:text-slate-400">Cerrados</div>
                <div class="p-2 bg-emerald-500/10 rounded-lg text-emerald-600 dark:text-emerald-400 group-hover:bg-emerald-500/20 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-bold text-emerald-600 dark:text-emerald-400">{{ $stats['cerrados'] ?? 0 }}</div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">Tickets cerrados</div>
        </div>

        <div class="rounded-2xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 p-5 shadow-sm hover:bg-slate-200 dark:hover:bg-white/10 transition-colors group">
            <div class="flex items-center justify-between mb-2">
                <div class="text-sm font-medium text-slate-500 dark:text-slate-400">SLA vencido</div>
                <div class="p-2 bg-red-500/10 rounded-lg text-red-600 dark:text-red-400 group-hover:bg-red-500/20 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-bold text-red-600 dark:text-red-400">{{ $stats['vencidos'] ?? 0 }}</div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">Fuera de SLA</div>
        </div>
    </div>

    {{-- Segunda fila: tarjetas de acción rápida --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        {{-- SLA vencido (acción) --}}
        <a href="{{ route('tickets.index') }}?filtroSla=vencido"
           class="rounded-2xl bg-red-500/10 border border-red-500/20 p-5 shadow-sm hover:bg-red-500/20 hover:border-red-500/30 transition-colors group">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <div class="text-sm font-medium text-red-600 dark:text-red-400">⚠️ SLA vencido</div>
                    <div class="text-[10px] text-red-500/70 uppercase tracking-wider mt-0.5">Requiere atención inmediata</div>
                </div>
                <div class="p-2 bg-red-500/20 rounded-lg text-red-500 group-hover:bg-red-500/30 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-bold text-red-600 dark:text-red-400">{{ $stats['vencidos'] ?? 0 }}</div>
            <div class="mt-2 block">
                <span class="text-xs font-medium text-red-600 dark:text-red-400 inline-flex items-center gap-1">
                    Ver tickets →
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
            </div>
        </a>

        {{-- Por vencer (24h) --}}
        <a href="{{ route('tickets.index') }}?filtroSla=por_vencer"
           class="rounded-2xl bg-amber-500/10 border border-amber-500/20 p-5 shadow-sm hover:bg-amber-500/20 hover:border-amber-500/30 transition-colors group">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <div class="text-sm font-medium text-amber-600 dark:text-amber-400">⏳ Por vencer (24h)</div>
                    <div class="text-[10px] text-amber-500/70 uppercase tracking-wider mt-0.5">Vence en las próximas 24 horas</div>
                </div>
                <div class="p-2 bg-amber-500/20 rounded-lg text-amber-500 group-hover:bg-amber-500/30 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-bold text-amber-600 dark:text-amber-400">{{ $stats['por_vencer'] ?? 0 }}</div>
            <div class="mt-2 block">
                <span class="text-xs font-medium text-amber-600 dark:text-amber-400 inline-flex items-center gap-1">
                    Ver tickets →
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
            </div>
        </a>

        {{-- Tickets Nuevos (renombrado de "Nuevos") --}}
        <a href="{{ route('tickets.index') }}?filtroEstado=nuevo"
           class="rounded-2xl bg-cy-500/10 border border-cy-500/20 p-5 shadow-sm hover:bg-cy-500/20 hover:border-cy-500/30 transition-colors group">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <div class="text-sm font-medium text-cyan-600 dark:text-cy-400">🆕 Tickets nuevos</div>
                    <div class="text-[10px] text-cy-500/70 uppercase tracking-wider mt-0.5">Tickets creados recientemente</div>
                </div>
                <div class="p-2 bg-cy-500/20 rounded-lg text-cy-500 group-hover:bg-cy-500/30 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-bold text-cyan-600 dark:text-cy-400">{{ $stats['nuevos'] ?? 0 }}</div>
            <div class="mt-2 block">
                <span class="text-xs font-medium text-cyan-600 dark:text-cy-400 inline-flex items-center gap-1">
                    Ver tickets →
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
            </div>
        </a>

        {{-- Alertas sin leer --}}
        <a href="{{ route('alertas.index') }}"
           class="rounded-2xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 p-5 shadow-sm hover:bg-slate-200 dark:hover:bg-white/10 transition-colors group">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <div class="text-sm font-medium text-slate-500 dark:text-slate-400">⏰ Alertas sin leer</div>
                    <div class="text-[10px] text-slate-500/70 uppercase tracking-wider mt-0.5">Notificaciones de auditoría pendientes</div>
                </div>
                <div class="p-2 bg-slate-500/20 rounded-lg text-slate-500 dark:text-slate-400 group-hover:bg-slate-500/30 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a-2 2 0 01-2 2 2 2 0 01-2-2v-1m6 0a-2 2 0 01-2-2 2 2 0 01-2-2v-1m4-1h.01M7 15a2 2 0 012-2h2.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01-.293.707V19a2 2 0 01-2 2h-2a2 2 0 01-2-2v-1z"/>
                    </svg>
                </div>
            </div>
            <div class="text-3xl font-bold text-slate-500 dark:text-slate-400">{{ $stats['alertas_sin_leer'] ?? 0 }}</div>
            <div class="mt-2 block">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400 inline-flex items-center gap-1">
                    Ver alertas →
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </span>
            </div>
        </a>
    </div>

    {{-- INFO CON DATOS: solo administrador --}}
    @if ($infoAdmin)
        <div class="rounded-2xl bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="font-semibold text-slate-900 dark:text-white">📊 Resumen del sistema</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Datos generales de la operación.</p>
                </div>
                <a href="{{ route('control.index') }}"
                   class="text-xs font-medium text-cyan-600 dark:text-cy-400 hover:text-cyan-700 dark:hover:text-cyan-300 transition-colors">
                    Panel de control →
                </a>
            </div>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                <div class="rounded-xl bg-slate-100 dark:bg-white/5 p-4 text-center border border-slate-200 dark:border-white/5">
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $infoAdmin['total_usuarios'] }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Usuarios</div>
                </div>
                <div class="rounded-xl bg-slate-100 dark:bg-white/5 p-4 text-center border border-slate-200 dark:border-white/5">
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $infoAdmin['total_supervisores'] }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Supervisores</div>
                </div>
                <div class="rounded-xl bg-slate-100 dark:bg-white/5 p-4 text-center border border-slate-200 dark:border-white/5">
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $infoAdmin['total_tecnicos'] }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Técnicos</div>
                </div>
                <div class="rounded-xl bg-slate-100 dark:bg-white/5 p-4 text-center border border-slate-200 dark:border-white/5">
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $infoAdmin['total_zonas'] }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Zonas activas</div>
                </div>
                <div class="rounded-xl bg-slate-100 dark:bg-white/5 p-4 text-center border border-slate-200 dark:border-white/5">
                    <div class="text-2xl font-bold text-slate-900 dark:text-white">{{ $infoAdmin['total_sitios'] }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Sitios</div>
                </div>
            </div>
        </div>
    @endif
@endsection