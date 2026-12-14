@extends('layouts.app')

@section('title', 'Panel de control')

@section('content')
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-slate-900 dark:text-white">Panel de control</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Estado y progreso de los tickets cargados. Solo lectura, para control del administrador.</p>
    </div>

    <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
        <div class="text-sm text-slate-500 dark:text-slate-400">Total de tickets cargados</div>
        <div class="mt-1 text-4xl font-bold text-slate-900 dark:text-white">{{ number_format($total, 0, ',', '.') }}</div>
    </div>

    <div class="mt-5 rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
        <h2 class="font-display font-semibold text-slate-900 dark:text-white">Estados de los tickets</h2>
        <div class="mt-4 space-y-3">
            @foreach ($porEstado as $estado => $datos)
                @php
                    $colores = [\App\Models\Ticket::NUEVO => 'bg-cy-500', \App\Models\Ticket::RESUELTO => 'bg-amber-500', \App\Models\Ticket::CERRADO => 'bg-emerald-500'];
                    $color = $colores[$estado] ?? 'bg-slate-500';
                @endphp
                <div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="font-medium text-slate-600 dark:text-slate-300 capitalize">{{ $estado }}</span>
                        <span class="text-slate-500">{{ number_format($datos['cantidad'], 0, ',', '.') }} · {{ $datos['porcentaje'] }}%</span>
                    </div>
                    <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-white/10">
                        <div class="h-full rounded-full {{ $color }}" style="width: {{ $datos['porcentaje'] }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Por tipo de orden</h2>
            <div class="mt-4 space-y-3">
                @foreach ($porTipo as $tipo => $datos)
                    <div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-slate-600 dark:text-slate-300 capitalize">{{ $tipo }}</span>
                            <span class="text-slate-500">{{ number_format($datos['cantidad'], 0, ',', '.') }} · {{ $datos['porcentaje'] }}%</span>
                        </div>
                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-white/10">
                            <div class="h-full rounded-full {{ $tipo === 'correctivo' ? 'bg-orange-500' : 'bg-cy-500' }}" style="width: {{ $datos['porcentaje'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Progreso por zona</h2>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-xs uppercase text-slate-500 dark:text-slate-400">
                        <tr><th class="py-2 text-left">Zona</th><th class="py-2 text-right">Tickets</th><th class="py-2 text-right">Cerrados</th><th class="py-2 text-right">Progreso</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                        @forelse ($porZona as $zona)
                            @php($pct = $zona['cantidad'] > 0 ? round($zona['cerrados'] / $zona['cantidad'] * 100) : 0)
                            <tr>
                                <td class="py-2 font-medium text-slate-600 dark:text-slate-300">{{ $zona['nombre'] }}</td>
                                <td class="py-2 text-right text-slate-500 dark:text-slate-400">{{ $zona['cantidad'] }}</td>
                                <td class="py-2 text-right text-emerald-600 dark:text-emerald-400">{{ $zona['cerrados'] }}</td>
                                <td class="py-2 text-right text-slate-500">{{ $pct }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-3 text-slate-500">No hay zonas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-5 rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 p-6 shadow-lg">
        <h2 class="font-display font-semibold text-slate-900 dark:text-white">👔 Control por supervisor</h2>
        <div class="mt-3 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr><th class="py-2 text-left">Supervisor</th><th class="py-2 text-right">Técnicos</th><th class="py-2 text-right">Zonas</th><th class="py-2 text-right">Tickets</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                    @forelse ($porSupervisor as $sup)
                        <tr>
                            <td class="py-2 font-medium text-slate-600 dark:text-slate-300">{{ $sup['nombre'] }}</td>
                            <td class="py-2 text-right text-slate-500 dark:text-slate-400">{{ $sup['tecnicos'] }}</td>
                            <td class="py-2 text-right text-slate-500 dark:text-slate-400">{{ $sup['zonas'] }}</td>
                            <td class="py-2 text-right text-slate-500 dark:text-slate-400">{{ $sup['tickets'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-3 text-slate-500">No hay supervisores.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5 overflow-hidden rounded-2xl bg-white dark:bg-night-800 border border-slate-200 dark:border-white/10 shadow-lg">
        <div class="border-b border-slate-200 dark:border-white/10 px-5 py-4">
            <h2 class="font-display font-semibold text-slate-900 dark:text-white">Últimos tickets cargados</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Estado actual de progreso de cada ticket.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-white/5 text-sm">
                <thead class="bg-slate-100 dark:bg-white/5 text-left text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">
                    <tr><th class="px-4 py-3">N° Orden</th><th class="px-4 py-3">Asunto</th><th class="px-4 py-3">Sitio</th><th class="px-4 py-3">Estado</th><th class="px-4 py-3">Prioridad</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-white/5">
                    @forelse ($recientes as $ticket)
                        <tr class="hover:bg-slate-100 dark:hover:bg-white/5 transition-colors">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-slate-600 dark:text-slate-300">{{ $ticket->numero_orden }}</td>
                            <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $ticket->texto_breve }}</td>
                            <td class="px-4 py-3 text-slate-500 dark:text-slate-400">{{ $ticket->sitio?->nombre ?? '—' }}</td>
                            <td class="px-4 py-3">@include('partials.badge-estado', ['estado' => $ticket->estado_workflow])</td>
                            <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $ticket->prioridad }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right"><a href="{{ route('tickets.show', $ticket) }}" class="text-xs font-semibold text-cyan-600 dark:text-cy-400 hover:underline transition-colors">Ver</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No hay tickets todavía.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
